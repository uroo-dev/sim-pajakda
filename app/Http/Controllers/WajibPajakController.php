<?php

namespace App\Http\Controllers;

use App\Http\Requests\WajibPajak\SaveWajibPajakRequest;
use App\Http\Requests\WajibPajak\StatusWajibPajakRequest;
use App\Http\Requests\WajibPajak\UploadLampiranWajibPajakRequest;
use App\Models\Kecamatan;
use App\Models\LampiranWajibPajak;
use App\Models\RiwayatStatusWajibPajak;
use App\Models\WajibPajak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WajibPajakController extends Controller
{
    public function index(Request $request): View
    {
        $query = WajibPajak::with('kelurahan.kecamatan')->orderByDesc('created_at');
        if ($request->user()->hasRole('WAJIB_PAJAK')) {
            $query->where('user_id', $request->user()->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('jenis_wp')) {
            $query->where('jenis_wp', $request->jenis_wp);
        }
        if ($request->filled('search')) {
            $this->applySearch($query, trim((string) $request->search));
        }

        $wajibPajaks = $query->paginate(15)->withQueryString();

        return view('wajib-pajak.index', [
            'wajibPajaks' => $wajibPajaks,
            'filter' => $request->only(['status', 'jenis_wp', 'search']),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasRole('WAJIB_PAJAK')) {
            return redirect()->route('portal.register-wp');
        }

        return view('wajib-pajak.create', [
            'kecamatans' => Kecamatan::orderBy('nama_kecamatan')->with('kelurahans')->get(),
        ]);
    }

    public function store(SaveWajibPajakRequest $request): RedirectResponse
    {
        $wajibPajak = $this->createFromRequest($request->validated(), null, $request->user()->id);

        return redirect()->route('wajib-pajak.show', $wajibPajak)->with('status', 'Wajib Pajak berhasil didaftarkan.');
    }

    public function show(Request $request, WajibPajak $wajibPajak): View
    {
        $this->pastikanPemilik($request, $wajibPajak);
        $wajibPajak->load(['kelurahan.kecamatan', 'creator', 'verifier', 'lampirans', 'riwayatStatus.pengubah']);

        return view('wajib-pajak.show', ['wp' => $wajibPajak]);
    }

    public function edit(Request $request, WajibPajak $wajibPajak): View
    {
        $this->pastikanPemilik($request, $wajibPajak);
        if (! in_array($wajibPajak->status, ['DRAFT', 'DITOLAK'], true)) {
            abort(403, 'WP dengan status ini tidak dapat diedit.');
        }

        return view('wajib-pajak.edit', [
            'wp' => $wajibPajak,
            'kecamatans' => Kecamatan::orderBy('nama_kecamatan')->with('kelurahans')->get(),
        ]);
    }

    public function update(SaveWajibPajakRequest $request, WajibPajak $wajibPajak): RedirectResponse
    {
        if (! in_array($wajibPajak->status, ['DRAFT', 'DITOLAK'], true)) {
            return back()->withErrors(['error' => 'WP dengan status ini tidak dapat diubah.']);
        }

        $data = $request->validated();
        $before = ['nama_wp' => $wajibPajak->nama_wp, 'no_hp' => $wajibPajak->no_hp, 'email' => $wajibPajak->email];
        $attributes = collect($data)->except('nik')->all();
        if (! empty($data['nik'])) {
            $attributes['nik_hash'] = $this->hashNik($data['nik']);
            $attributes['nik_encrypted'] = $this->enkripsiNik($data['nik']);
        }

        DB::transaction(function () use ($wajibPajak, $attributes, $before): void {
            $wajibPajak->update($attributes);
            $this->recordAudit('WP_UPDATE', 'wajib_pajaks', $wajibPajak->id, $before, ['nama_wp' => $wajibPajak->nama_wp]);
        });

        return redirect()->route('wajib-pajak.show', $wajibPajak)->with('status', 'Data WP berhasil diperbarui.');
    }

    public function destroy(Request $request, WajibPajak $wajibPajak): RedirectResponse
    {
        $this->pastikanPemilik($request, $wajibPajak);
        if ($wajibPajak->status !== 'DRAFT') {
            return back()->withErrors(['error' => 'Hanya WP berstatus DRAFT yang dapat dihapus.']);
        }

        $sebelum = ['nama_wp' => $wajibPajak->nama_wp];
        $lampiranPaths = $wajibPajak->lampirans()->pluck('path_file')->all();
        $wajibPajak->delete();
        foreach ($lampiranPaths as $path) {
            Storage::disk('local')->delete($path);
        }

        $this->recordAudit('WP_DELETE', 'wajib_pajaks', $wajibPajak->id, $sebelum, ['channel' => 'web']);

        return redirect()->route('wajib-pajak.index')->with('status', 'WP berhasil dihapus.');
    }

    public function submit(StatusWajibPajakRequest $request, WajibPajak $wajibPajak): RedirectResponse
    {
        abort_unless(in_array($wajibPajak->status, ['DRAFT', 'DITOLAK'], true), 422);
        $this->changeStatus($wajibPajak, 'MENUNGGU_VERIFIKASI', null, $request->user()->id, 'WP_SUBMIT');

        return back()->with('status', 'Wajib Pajak diajukan untuk verifikasi.');
    }

    public function verify(StatusWajibPajakRequest $request, WajibPajak $wajibPajak): RedirectResponse
    {
        abort_unless(in_array($wajibPajak->status, ['DRAFT', 'MENUNGGU_VERIFIKASI'], true), 422);
        DB::transaction(function () use ($request, $wajibPajak): void {
            $current = WajibPajak::query()->lockForUpdate()->findOrFail($wajibPajak->id);
            abort_unless(in_array($current->status, ['DRAFT', 'MENUNGGU_VERIFIKASI'], true), 422);
            $before = $current->status;
            $current->update([
                'status' => 'AKTIF',
                'npwpd' => $current->npwpd ?: $this->npwpd(),
                'diverifikasi_oleh' => $request->user()->id,
                'tanggal_verifikasi' => now(),
                'tanggal_aktivasi' => today(),
                'alasan_penolakan' => null,
            ]);
            $this->recordStatus($current, $before, 'AKTIF', null, $request->user()->id);
            $this->recordAudit('WP_VERIFIKASI', 'wajib_pajaks', $current->id, ['status' => $before], ['status' => 'AKTIF', 'npwpd' => $current->npwpd]);
        }, 3);

        return back()->with('status', 'Wajib Pajak diverifikasi dan NPWPD diterbitkan.');
    }

    public function reject(StatusWajibPajakRequest $request, WajibPajak $wajibPajak): RedirectResponse
    {
        abort_unless(in_array($wajibPajak->status, ['DRAFT', 'MENUNGGU_VERIFIKASI'], true), 422);
        $this->changeStatus($wajibPajak, 'DITOLAK', $request->validated('alasan'), $request->user()->id, 'WP_REJECT');

        return back()->with('status', 'Pendaftaran Wajib Pajak ditolak.');
    }

    public function nonaktif(StatusWajibPajakRequest $request, WajibPajak $wajibPajak): RedirectResponse
    {
        abort_unless($wajibPajak->status === 'AKTIF', 422);
        $this->changeStatus($wajibPajak, 'NONAKTIF', $request->validated('alasan'), $request->user()->id, 'WP_NONAKTIF');

        return back()->with('status', 'Wajib Pajak dinonaktifkan.');
    }

    public function aktifkan(StatusWajibPajakRequest $request, WajibPajak $wajibPajak): RedirectResponse
    {
        abort_unless($wajibPajak->status === 'NONAKTIF', 422);
        DB::transaction(function () use ($request, $wajibPajak): void {
            $before = $wajibPajak->status;
            $wajibPajak->update(['status' => 'AKTIF', 'alasan_nonaktif' => null]);
            $this->recordStatus($wajibPajak, $before, 'AKTIF', null, $request->user()->id);
            $this->recordAudit('WP_AKTIFKAN', 'wajib_pajaks', $wajibPajak->id, ['status' => $before], ['status' => 'AKTIF']);
        });

        return back()->with('status', 'Wajib Pajak diaktifkan kembali.');
    }

    /** Portal mandiri — user login tanpa WP bisa self-register. */
    public function showSelfRegister(Request $request): View|RedirectResponse
    {
        if (WajibPajak::where('user_id', $request->user()->id)->exists()) {
            return redirect()->route('profile')->with('status', 'Anda sudah memiliki WP terdaftar.');
        }

        return view('wajib-pajak.self-register', [
            'kecamatans' => Kecamatan::orderBy('nama_kecamatan')->with('kelurahans')->get(),
        ]);
    }

    public function selfRegister(SaveWajibPajakRequest $request): RedirectResponse
    {
        if (WajibPajak::query()->where('user_id', $request->user()->id)->exists()) {
            return back()->withErrors(['error' => 'Anda sudah memiliki WP terdaftar.']);
        }

        $this->createFromRequest($request->validated(), $request->user()->id, $request->user()->id);

        return redirect()->route('portal.dashboard')->with('status', 'Pendaftaran WP berhasil. Menunggu verifikasi petugas.');
    }

    public function uploadLampiran(UploadLampiranWajibPajakRequest $request, WajibPajak $wajibPajak): RedirectResponse
    {
        $file = $request->file('file');
        $path = $file->store("lampiran_wajib_pajak/{$wajibPajak->id}", 'local');
        $lampiran = LampiranWajibPajak::query()->create([
            'wajib_pajak_id' => $wajibPajak->id,
            'uploaded_by' => $request->user()->id,
            'jenis_lampiran' => $request->validated('jenis_lampiran'),
            'nama_file' => basename(str_replace('\\', '/', $file->getClientOriginalName())),
            'path_file' => $path,
            'mime_type' => $file->getMimeType(),
            'ukuran_file' => $file->getSize(),
        ]);
        $this->recordAudit('WP_LAMPIRAN_UPLOAD', 'lampiran_wajib_pajaks', $lampiran->id, null, ['wajib_pajak_id' => $wajibPajak->id]);

        return back()->with('status', 'Lampiran berhasil diunggah.');
    }

    public function deleteLampiran(Request $request, WajibPajak $wajibPajak, LampiranWajibPajak $lampiran): RedirectResponse
    {
        abort_unless((int) $lampiran->wajib_pajak_id === (int) $wajibPajak->id, 404);
        Storage::disk('local')->delete($lampiran->path_file);
        $lampiran->delete();
        $this->recordAudit('WP_LAMPIRAN_DELETE', 'lampiran_wajib_pajaks', $lampiran->id);

        return back()->with('status', 'Lampiran berhasil dihapus.');
    }

    // --- Helpers ---

    private function pastikanPemilik(Request $request, WajibPajak $wajibPajak): void
    {
        $user = $request->user();
        if ($user?->hasRole('WAJIB_PAJAK')) {
            abort_unless((int) $wajibPajak->user_id === (int) $user->id, 404);
        }
    }

    private function createFromRequest(array $data, ?int $userId, int $dibuatOleh): WajibPajak
    {
        $payload = [
            'user_id' => $userId,
            'kelurahan_id' => $data['kelurahan_id'],
            'jenis_wp' => $data['jenis_wp'],
            'nama_wp' => $data['nama_wp'],
            'nama_penanggung_jawab' => $data['nama_penanggung_jawab'] ?? null,
            'alamat' => $data['alamat'],
            'kode_pos' => $data['kode_pos'] ?? null,
            'no_hp' => $data['no_hp'],
            'email' => $data['email'] ?? null,
            'nib' => $data['nib'] ?? null,
            'npwp' => $data['npwp'] ?? null,
            'status' => 'DRAFT',
            'dibuat_oleh' => $dibuatOleh,
            'tanggal_pendaftaran' => now(),
        ];

        $nik = $data['nik'] ?? null;
        if (filled($nik)) {
            $payload['nik_hash'] = $this->hashNik($nik);
            $payload['nik_encrypted'] = $this->enkripsiNik($nik);
        }

        return DB::transaction(function () use ($payload, $userId, $dibuatOleh): WajibPajak {
            $wajibPajak = WajibPajak::query()->create($payload);
            $this->recordStatus($wajibPajak, null, 'DRAFT', null, $dibuatOleh);
            $this->recordAudit('WP_CREATE', 'wajib_pajaks', $wajibPajak->id, null, [
                'nama_wp' => $wajibPajak->nama_wp,
                'jenis_wp' => $wajibPajak->jenis_wp,
                'self_reg' => $userId !== null,
                'channel' => 'web',
            ]);

            return $wajibPajak;
        }, 3);
    }

    private function changeStatus(WajibPajak $wajibPajak, string $status, ?string $reason, int $actorId, string $activity): void
    {
        DB::transaction(function () use ($wajibPajak, $status, $reason, $actorId, $activity): void {
            $before = $wajibPajak->status;
            $values = ['status' => $status, 'alasan_penolakan' => $status === 'DITOLAK' ? $reason : null];
            if ($status === 'NONAKTIF') {
                $values['alasan_nonaktif'] = $reason;
            }
            $wajibPajak->update($values);
            $this->recordStatus($wajibPajak, $before, $status, $reason, $actorId);
            $this->recordAudit($activity, 'wajib_pajaks', $wajibPajak->id, ['status' => $before], ['status' => $status]);
        });
    }

    private function recordStatus(WajibPajak $wajibPajak, ?string $before, string $after, ?string $reason, int $actorId): void
    {
        RiwayatStatusWajibPajak::query()->create([
            'wajib_pajak_id' => $wajibPajak->id,
            'diubah_oleh' => $actorId,
            'status_sebelumnya' => $before,
            'status_baru' => $after,
            'alasan' => $reason,
        ]);
    }

    private function nextSeq(string $type): int
    {
        return DB::transaction(function () use ($type): int {
            DB::table('nomor_dokumens')->insertOrIgnore([
                'jenis_dokumen' => $type,
                'tahun' => now()->year,
                'prefix' => $type,
                'nomor_terakhir' => 0,
                'panjang_nomor' => 7,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $row = DB::table('nomor_dokumens')->where('jenis_dokumen', $type)->where('tahun', now()->year)->lockForUpdate()->first();
            $sequence = (int) $row->nomor_terakhir + 1;
            DB::table('nomor_dokumens')->where('id', $row->id)->update(['nomor_terakhir' => $sequence, 'updated_at' => now()]);

            return $sequence;
        }, 3);
    }

    private function npwpd(): string
    {
        return sprintf('P.%s.%07d', now()->format('y'), $this->nextSeq('NPWPD'));
    }

    private function applySearch($query, string $q): void
    {
        if (ctype_digit($q) && strlen($q) === 16) {
            $query->where('nik_hash', $this->hashNik($q));

            return;
        }
        $qLower = strtolower($q);
        $query->where(function ($w) use ($qLower) {
            $w->whereRaw('LOWER(nama_wp) LIKE ?', ["%{$qLower}%"])
                ->orWhereRaw('LOWER(COALESCE(npwpd, "")) LIKE ?', ["%{$qLower}%"])
                ->orWhereRaw('LOWER(no_hp) LIKE ?', ["%{$qLower}%"]);
        });
    }

    // --- NIK (inline dari NikHasher) ---

    /** Hash deterministik untuk uniqueness + pencarian exact. */
    private function hashNik(string $nik): string
    {
        return hash('sha256', config('app.key').'::'.$nik);
    }

    /** Enkripsi NIK untuk disimpan (bisa didekripsi balik untuk display). */
    private function enkripsiNik(string $nik): string
    {
        return Crypt::encryptString($nik);
    }
}
