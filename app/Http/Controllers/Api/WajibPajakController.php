<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\WajibPajak\SaveWajibPajakRequest;
use App\Http\Requests\WajibPajak\StatusWajibPajakRequest;
use App\Http\Requests\WajibPajak\UploadLampiranWajibPajakRequest;
use App\Models\LampiranWajibPajak;
use App\Models\RiwayatStatusWajibPajak;
use App\Models\WajibPajak;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class WajibPajakController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = WajibPajak::with('kelurahan.kecamatan')->orderByDesc('created_at');
        if ($request->user()?->hasRole('WAJIB_PAJAK')) {
            $query->where('user_id', $request->user()->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('jenis_wp')) {
            $query->where('jenis_wp', $request->jenis_wp);
        }
        if ($request->filled('kelurahan_id')) {
            $query->where('kelurahan_id', (int) $request->kelurahan_id);
        }
        if ($request->filled('search')) {
            $q = trim((string) $request->search);
            $this->applySearch($query, $q);
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => collect($data->items())->map(fn ($wp) => $this->formatList($wp))->all(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ]);
    }

    /** Pencarian cepat untuk picker / cek duplikat. */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => []]);
        }

        $query = WajibPajak::query()->limit(20);
        if ($request->user()?->hasRole('WAJIB_PAJAK')) {
            $query->where('user_id', $request->user()->id);
        }
        $this->applySearch($query, $q);

        $data = $query->get()->map(fn ($wp) => [
            'id' => $wp->id,
            'npwpd' => $wp->npwpd,
            'nama_wp' => $wp->nama_wp,
            'no_hp' => $wp->no_hp,
            'jenis_wp' => $wp->jenis_wp,
            'status' => $wp->status,
        ]);

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $data]);
    }

    public function show(WajibPajak $wajibPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanWajibPajak($wajibPajak)) {
            return $forbidden;
        }
        $wajibPajak->load(['kelurahan.kecamatan', 'creator', 'verifier', 'lampirans', 'riwayatStatus.pengubah']);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->formatDetail($wajibPajak),
        ]);
    }

    public function store(SaveWajibPajakRequest $request): JsonResponse
    {
        if ($request->user()?->hasRole('WAJIB_PAJAK')) {
            return response()->json(['success' => false, 'message' => 'Gunakan endpoint pendaftaran WP mandiri.'], 403);
        }
        $data = $request->validated();

        $wp = $this->createFromRequest($data, null, $request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'Wajib Pajak berhasil didaftarkan (status: DRAFT).',
            'data' => $this->formatDetail($wp),
        ], 201);
    }

    /** Self-registration — untuk user yang login tanpa WP. */
    public function selfRegister(SaveWajibPajakRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (WajibPajak::where('user_id', $request->user()->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah memiliki WP terdaftar.',
            ], 422);
        }

        $wp = $this->createFromRequest($data, $request->user()->id, $request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran WP berhasil. Menunggu verifikasi petugas.',
            'data' => $this->formatDetail($wp),
        ], 201);
    }

    public function update(SaveWajibPajakRequest $request, WajibPajak $wajibPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanWajibPajak($wajibPajak)) {
            return $forbidden;
        }
        $validated = $request->validated();

        if (! in_array($wajibPajak->status, ['DRAFT', 'DITOLAK'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya WP berstatus DRAFT atau DITOLAK yang dapat diubah.',
            ], 422);
        }

        $sebelum = [
            'nama_wp' => $wajibPajak->nama_wp,
            'no_hp' => $wajibPajak->no_hp,
            'email' => $wajibPajak->email,
            'alamat' => $wajibPajak->alamat,
            'jenis_wp' => $wajibPajak->jenis_wp,
        ];

        $data = [
            'jenis_wp' => $validated['jenis_wp'],
            'kelurahan_id' => $validated['kelurahan_id'],
            'nama_wp' => $validated['nama_wp'],
            'nama_penanggung_jawab' => $validated['nama_penanggung_jawab'] ?? null,
            'alamat' => $validated['alamat'],
            'kode_pos' => $validated['kode_pos'] ?? null,
            'no_hp' => $validated['no_hp'],
            'email' => $validated['email'] ?? null,
            'nib' => $validated['nib'] ?? null,
            'npwp' => $validated['npwp'] ?? null,
        ];

        if (! empty($validated['nik'])) {
            $data['nik_hash'] = $this->hashNik($validated['nik']);
            $data['nik_encrypted'] = $this->enkripsiNik($validated['nik']);
        }

        $wajibPajak->update($data);
        $wajibPajak->refresh()->load(['kelurahan.kecamatan', 'creator', 'verifier', 'lampirans', 'riwayatStatus.pengubah']);

        $this->recordAudit('WP_UPDATE', 'wajib_pajaks', $wajibPajak->id, $sebelum, [
            'nama_wp' => $wajibPajak->nama_wp,
            'no_hp' => $wajibPajak->no_hp,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data Wajib Pajak berhasil diperbarui.',
            'data' => $this->formatDetail($wajibPajak),
        ]);
    }

    public function destroy(WajibPajak $wajibPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanWajibPajak($wajibPajak)) {
            return $forbidden;
        }
        if ($wajibPajak->status !== 'DRAFT') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya WP berstatus DRAFT yang dapat dihapus. Untuk WP aktif, gunakan nonaktifkan (T16).',
            ], 422);
        }

        $sebelum = ['nama_wp' => $wajibPajak->nama_wp, 'no_hp' => $wajibPajak->no_hp];
        $lampiranPaths = $wajibPajak->lampirans()->pluck('path_file')->all();
        $wajibPajak->delete();
        foreach ($lampiranPaths as $path) {
            Storage::disk('local')->delete($path);
        }

        $this->recordAudit('WP_DELETE', 'wajib_pajaks', $wajibPajak->id, $sebelum, null);

        return response()->json([
            'success' => true,
            'message' => 'WP berhasil dihapus (soft delete).',
        ]);
    }

    public function uploadLampiran(UploadLampiranWajibPajakRequest $request, WajibPajak $wajibPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanWajibPajak($wajibPajak)) {
            return $forbidden;
        }

        $file = $request->file('file');
        $path = $file->store("lampiran_wajib_pajak/{$wajibPajak->id}", 'local');
        $namaAsli = basename(str_replace(chr(92), '/', $file->getClientOriginalName()));
        $namaFile = preg_replace('/[^A-Za-z0-9._ -]/', '_', $namaAsli) ?: 'lampiran';

        $lampiran = LampiranWajibPajak::create([
            'wajib_pajak_id' => $wajibPajak->id,
            'uploaded_by' => $request->user()->id,
            'jenis_lampiran' => $request->validated('jenis_lampiran'),
            'nama_file' => $namaFile,
            'path_file' => $path,
            'mime_type' => $file->getMimeType(),
            'ukuran_file' => $file->getSize(),
        ]);

        $this->recordAudit('WP_LAMPIRAN_UPLOAD', 'lampiran_wajib_pajaks', $lampiran->id, null, [
            'wajib_pajak_id' => $wajibPajak->id,
            'jenis_lampiran' => $lampiran->jenis_lampiran,
            'nama_file' => $lampiran->nama_file,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lampiran berhasil diunggah.',
            'data' => [
                'id' => $lampiran->id,
                'jenis_lampiran' => $lampiran->jenis_lampiran,
                'nama_file' => $lampiran->nama_file,
                'mime_type' => $lampiran->mime_type,
                'ukuran_file' => $lampiran->ukuran_file,
            ],
        ], 201);
    }

    public function deleteLampiran(WajibPajak $wajibPajak, LampiranWajibPajak $lampiran): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanWajibPajak($wajibPajak)) {
            return $forbidden;
        }
        if ($lampiran->wajib_pajak_id !== $wajibPajak->id) {
            return response()->json(['success' => false, 'message' => 'Lampiran tidak sesuai WP.'], 404);
        }

        Storage::disk('local')->delete($lampiran->path_file);
        $lampiran->delete();

        $this->recordAudit('WP_LAMPIRAN_DELETE', 'lampiran_wajib_pajaks', $lampiran->id, [
            'jenis_lampiran' => $lampiran->jenis_lampiran,
            'nama_file' => $lampiran->nama_file,
        ], null);

        return response()->json(['success' => true, 'message' => 'Lampiran berhasil dihapus.']);
    }

    // --- Alur Status WP ---

    /** Ajukan WP untuk diverifikasi (DRAFT/DITOLAK → MENUNGGU_VERIFIKASI). */
    public function submit(StatusWajibPajakRequest $request, WajibPajak $wajibPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanWajibPajak($wajibPajak)) {
            return $forbidden;
        }
        if (! in_array($wajibPajak->status, ['DRAFT', 'DITOLAK'], true)) {
            return response()->json(['success' => false, 'message' => 'Hanya WP berstatus DRAFT atau DITOLAK yang dapat diajukan.'], 422);
        }

        $this->transitionStatus($wajibPajak, 'MENUNGGU_VERIFIKASI', null, $request->user()->id, 'WP_SUBMIT');

        return response()->json(['success' => true, 'message' => 'WP berhasil diajukan untuk verifikasi.', 'data' => $this->formatDetail($this->loadDetail($wajibPajak))]);
    }

    public function verify(StatusWajibPajakRequest $request, WajibPajak $wajibPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanWajibPajak($wajibPajak)) {
            return $forbidden;
        }
        if (! in_array($wajibPajak->status, ['DRAFT', 'MENUNGGU_VERIFIKASI'], true)) {
            return response()->json(['success' => false, 'message' => 'Hanya WP berstatus DRAFT atau MENUNGGU_VERIFIKASI yang dapat diverifikasi.'], 422);
        }

        DB::transaction(function () use ($request, $wajibPajak): void {
            $beforeStatus = $wajibPajak->status;
            $beforeNumber = $wajibPajak->npwpd;
            $wajibPajak->update([
                'status' => 'AKTIF',
                'npwpd' => $wajibPajak->npwpd ?: $this->npwpd(),
                'diverifikasi_oleh' => $request->user()->id,
                'tanggal_verifikasi' => now(),
                'tanggal_aktivasi' => today(),
                'alasan_penolakan' => null,
            ]);
            $this->catatRiwayatStatus($wajibPajak, $beforeStatus, 'AKTIF', null, $request->user()->id);
            $this->recordAudit('WP_VERIFIKASI', 'wajib_pajaks', $wajibPajak->id, ['status' => $beforeStatus, 'npwpd' => $beforeNumber], ['status' => 'AKTIF', 'npwpd' => $wajibPajak->npwpd]);
        }, 3);

        return response()->json(['success' => true, 'message' => 'WP berhasil diverifikasi dan diaktifkan.', 'data' => $this->formatDetail($this->loadDetail($wajibPajak))]);
    }

    public function reject(StatusWajibPajakRequest $request, WajibPajak $wajibPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanWajibPajak($wajibPajak)) {
            return $forbidden;
        }
        if (! in_array($wajibPajak->status, ['DRAFT', 'MENUNGGU_VERIFIKASI'], true)) {
            return response()->json(['success' => false, 'message' => 'Hanya WP berstatus DRAFT atau MENUNGGU_VERIFIKASI yang dapat ditolak.'], 422);
        }

        $this->transitionStatus($wajibPajak, 'DITOLAK', $request->validated('alasan'), $request->user()->id, 'WP_TOLAK');

        return response()->json(['success' => true, 'message' => 'WP berhasil ditolak.', 'data' => $this->formatDetail($this->loadDetail($wajibPajak))]);
    }

    public function nonaktif(StatusWajibPajakRequest $request, WajibPajak $wajibPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanWajibPajak($wajibPajak)) {
            return $forbidden;
        }
        if ($wajibPajak->status !== 'AKTIF') {
            return response()->json(['success' => false, 'message' => 'Hanya WP berstatus AKTIF yang dapat dinonaktifkan.'], 422);
        }

        $this->transitionStatus($wajibPajak, 'NONAKTIF', $request->validated('alasan'), $request->user()->id, 'WP_NONAKTIF');

        return response()->json(['success' => true, 'message' => 'WP berhasil dinonaktifkan.', 'data' => $this->formatDetail($this->loadDetail($wajibPajak))]);
    }

    public function aktifkan(StatusWajibPajakRequest $request, WajibPajak $wajibPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanWajibPajak($wajibPajak)) {
            return $forbidden;
        }
        if ($wajibPajak->status !== 'NONAKTIF') {
            return response()->json(['success' => false, 'message' => 'Hanya WP berstatus NONAKTIF yang dapat diaktifkan kembali.'], 422);
        }

        $this->transitionStatus($wajibPajak, 'AKTIF', null, $request->user()->id, 'WP_AKTIFKAN');

        return response()->json(['success' => true, 'message' => 'WP berhasil diaktifkan kembali.', 'data' => $this->formatDetail($this->loadDetail($wajibPajak))]);
    }

    // --- Helpers ---

    /** Muat ulang WP beserta relasi standar untuk format detail. */
    private function transitionStatus(WajibPajak $wajibPajak, string $status, ?string $reason, int $actorId, string $activity): void
    {
        DB::transaction(function () use ($wajibPajak, $status, $reason, $actorId, $activity): void {
            $before = $wajibPajak->status;
            $changes = ['status' => $status, 'alasan_penolakan' => $status === 'DITOLAK' ? $reason : null];
            if ($status === 'NONAKTIF') {
                $changes['alasan_nonaktif'] = $reason;
            } elseif ($status === 'AKTIF') {
                $changes['alasan_nonaktif'] = null;
            }
            $wajibPajak->update($changes);
            $this->catatRiwayatStatus($wajibPajak, $before, $status, $reason, $actorId);
            $this->recordAudit($activity, 'wajib_pajaks', $wajibPajak->id, ['status' => $before], ['status' => $status]);
        }, 3);
    }

    private function cekKepemilikanWajibPajak(WajibPajak $wajibPajak): ?JsonResponse
    {
        $user = request()->user();
        if ($user?->hasRole('WAJIB_PAJAK') && (int) $wajibPajak->user_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'Wajib Pajak tidak ditemukan.'], 404);
        }

        return null;
    }

    private function loadDetail(WajibPajak $wajibPajak): WajibPajak
    {
        return $wajibPajak->refresh()->load([
            'kelurahan.kecamatan',
            'creator',
            'verifier',
            'lampirans',
            'riwayatStatus.pengubah',
        ]);
    }

    /** Catat perubahan status WP ke tabel riwayat_status_wajib_pajaks. */
    private function catatRiwayatStatus(
        WajibPajak $wajibPajak,
        ?string $statusSebelumnya,
        string $statusBaru,
        ?string $alasan = null,
        ?int $userId = null,
    ): void {
        RiwayatStatusWajibPajak::create([
            'wajib_pajak_id' => $wajibPajak->id,
            'diubah_oleh' => $userId ?? auth()->id() ?? $wajibPajak->dibuat_oleh ?? $wajibPajak->user_id,
            'status_sebelumnya' => $statusSebelumnya,
            'status_baru' => $statusBaru,
            'alasan' => $alasan,
        ]);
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
            'didaftarkan_via' => $userId !== null ? 'PORTAL' : 'PETUGAS',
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
            $this->catatRiwayatStatus($wajibPajak, null, 'DRAFT', null, $dibuatOleh);
            $this->recordAudit('WP_CREATE', 'wajib_pajaks', $wajibPajak->id, null, [
                'nama_wp' => $wajibPajak->nama_wp,
                'jenis_wp' => $wajibPajak->jenis_wp,
                'no_hp' => $wajibPajak->no_hp,
                'self_reg' => $userId !== null,
            ]);

            return $wajibPajak->load(['kelurahan.kecamatan', 'creator', 'verifier', 'lampirans', 'riwayatStatus.pengubah']);
        }, 3);
    }

    private function applySearch($query, string $q): void
    {
        // Kalau 16 digit angka → coba exact NIK hash
        if (ctype_digit($q) && strlen($q) === 16) {
            $query->where('nik_hash', $this->hashNik($q));

            return;
        }

        // Selain itu → LIKE pada nama, npwpd, no_hp
        $qLower = strtolower($q);
        $query->where(function ($w) use ($qLower) {
            $w->whereRaw('LOWER(nama_wp) LIKE ?', ["%{$qLower}%"])
                ->orWhereRaw('LOWER(COALESCE(npwpd, "")) LIKE ?', ["%{$qLower}%"])
                ->orWhereRaw('LOWER(no_hp) LIKE ?', ["%{$qLower}%"]);
        });
    }

    private function formatList(WajibPajak $wp): array
    {
        return [
            'id' => $wp->id,
            'npwpd' => $wp->npwpd,
            'nama_wp' => $wp->nama_wp,
            'jenis_wp' => $wp->jenis_wp,
            'nik_masked' => $wp->nik_masked,
            'no_hp' => $wp->no_hp,
            'email' => $wp->email,
            'status' => $wp->status,
            'status_label' => $wp->status_label,
            'kelurahan' => $wp->kelurahan ? [
                'id' => $wp->kelurahan->id,
                'nama' => $wp->kelurahan->nama_kelurahan,
                'kecamatan' => $wp->kelurahan->kecamatan?->nama_kecamatan,
            ] : null,
        ];
    }

    private function formatDetail(WajibPajak $wp): array
    {
        return [
            'id' => $wp->id,
            'npwpd' => $wp->npwpd,
            'jenis_wp' => $wp->jenis_wp,
            'nama_wp' => $wp->nama_wp,
            'nama_penanggung_jawab' => $wp->nama_penanggung_jawab,
            'nik_masked' => $wp->nik_masked,
            'nib' => $wp->nib,
            'npwp' => $wp->npwp,
            'alamat' => $wp->alamat,
            'kode_pos' => $wp->kode_pos,
            'no_hp' => $wp->no_hp,
            'email' => $wp->email,
            'kelurahan' => $wp->kelurahan ? [
                'id' => $wp->kelurahan->id,
                'nama' => $wp->kelurahan->nama_kelurahan,
                'kecamatan' => $wp->kelurahan->kecamatan?->nama_kecamatan,
            ] : null,
            'status' => $wp->status,
            'status_label' => $wp->status_label,
            'tanggal_pendaftaran' => $wp->tanggal_pendaftaran?->toIso8601String(),
            'tanggal_verifikasi' => $wp->tanggal_verifikasi?->toIso8601String(),
            'tanggal_aktivasi' => $wp->tanggal_aktivasi?->toDateString(),
            'alasan_penolakan' => $wp->alasan_penolakan,
            'alasan_nonaktif' => $wp->alasan_nonaktif,
            'creator' => $wp->creator ? ['id' => $wp->creator->id, 'name' => $wp->creator->name] : null,
            'verifier' => $wp->verifier ? ['id' => $wp->verifier->id, 'name' => $wp->verifier->name] : null,
            'lampirans' => $wp->lampirans->map(fn ($l) => [
                'id' => $l->id,
                'jenis_lampiran' => $l->jenis_lampiran,
                'nama_file' => $l->nama_file,
                'mime_type' => $l->mime_type,
                'ukuran_file' => $l->ukuran_file,
            ])->all(),
            'riwayat_status' => $wp->riwayatStatus->map(fn ($r) => [
                'id' => $r->id,
                'status_sebelumnya' => $r->status_sebelumnya,
                'status_baru' => $r->status_baru,
                'alasan' => $r->alasan,
                'user' => $r->pengubah ? $r->pengubah->name : null,
                'waktu' => $r->created_at?->toIso8601String(),
            ])->all(),
        ];
    }

    // --- Validasi (inline dari Form Request) ---

    /** Validasi pendaftaran WP baru; mengembalikan data tervalidasi. */
    private function hashNik(string $nik): string
    {
        return hash('sha256', config('app.key').'::'.$nik);
    }

    /** Enkripsi NIK untuk disimpan (bisa didekripsi balik untuk display). */
    private function enkripsiNik(string $nik): string
    {
        return Crypt::encryptString($nik);
    }

    /** Dekripsi NIK tersimpan; null bila kosong atau gagal. */
    private function dekripsiNik(?string $encrypted): ?string
    {
        if (! $encrypted) {
            return null;
        }
        try {
            return Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            return null;
        }
    }

    // --- Nomor dokumen (inline dari NomorPajakService) ---

    /** Nomor urut berikutnya untuk jenis dokumen + tahun tertentu. */
    private function nextSeq(string $jenisDokumen, ?int $tahun = null): int
    {
        $tahun ??= (int) now()->format('Y');

        return DB::transaction(function () use ($jenisDokumen, $tahun): int {
            DB::table('nomor_dokumens')->insertOrIgnore([
                'jenis_dokumen' => $jenisDokumen,
                'tahun' => $tahun,
                'prefix' => $jenisDokumen,
                'nomor_terakhir' => 0,
                'panjang_nomor' => 6,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $row = DB::table('nomor_dokumens')
                ->where('jenis_dokumen', $jenisDokumen)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            $next = ((int) $row->nomor_terakhir) + 1;

            DB::table('nomor_dokumens')
                ->where('id', $row->id)
                ->update(['nomor_terakhir' => $next, 'updated_at' => now()]);

            return $next;
        }, 3);
    }

    /** Format umum: PREFIX/TAHUN/000001. */
    private function nomor(string $prefix, ?int $tahun = null): string
    {
        $tahun ??= (int) now()->format('Y');
        $seq = $this->nextSeq($prefix, $tahun);

        return sprintf('%s/%d/%06d', $prefix, $tahun, $seq);
    }

    /** NPWPD format: P.26.0000001. */
    private function npwpd(?int $tahun = null): string
    {
        $tahun ??= (int) now()->format('Y');
        $seq = $this->nextSeq('NPWPD', $tahun);

        return sprintf('P.%s.%07d', substr((string) $tahun, -2), $seq);
    }

    /** NOPD format: N.26.0000001. */
    private function nopd(?int $tahun = null): string
    {
        $tahun ??= (int) now()->format('Y');
        $seq = $this->nextSeq('NOPD', $tahun);

        return sprintf('N.%s.%07d', substr((string) $tahun, -2), $seq);
    }

    /** Kode billing 15 digit: 8 + yymmdd + urut 8 digit. */
    private function kodeBilling(?CarbonInterface $tanggal = null): string
    {
        $tanggal ??= now();
        $seq = $this->nextSeq('BILLING', (int) $tanggal->format('Y'));

        return sprintf('8%s%08d', $tanggal->format('ymd'), $seq);
    }
}
