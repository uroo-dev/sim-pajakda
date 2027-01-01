<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ObjekPajak\AtributObjekPajakRequest;
use App\Http\Requests\ObjekPajak\SaveObjekPajakRequest;
use App\Http\Requests\ObjekPajak\StatusObjekPajakRequest;
use App\Http\Requests\ObjekPajak\UploadLampiranObjekPajakRequest;
use App\Models\AtributObjekPajak;
use App\Models\LampiranObjekPajak;
use App\Models\ObjekPajak;
use App\Models\RiwayatStatusObjekPajak;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ObjekPajakController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ObjekPajak::with(['wajibPajak', 'jenisPajak', 'kelurahan.kecamatan'])
            ->orderByDesc('created_at');

        if ($request->filled('wajib_pajak_id')) {
            $query->where('wajib_pajak_id', (int) $request->wajib_pajak_id);
        }
        if ($request->filled('jenis_pajak_id')) {
            $query->where('jenis_pajak_id', (int) $request->jenis_pajak_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('kelurahan_id')) {
            $query->where('kelurahan_id', (int) $request->kelurahan_id);
        }
        if ($request->filled('search')) {
            $q = strtolower(trim((string) $request->search));
            $query->where(function ($w) use ($q) {
                $w->whereRaw('LOWER(nama_objek) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(COALESCE(nopd, "")) LIKE ?', ["%{$q}%"]);
            });
        }

        // User ber-role WAJIB_PAJAK hanya boleh melihat OP miliknya sendiri.
        $user = $request->user();
        if ($user->hasRole('WAJIB_PAJAK')) {
            $wajibPajak = $user->wajibPajak;
            abort_unless($wajibPajak, 403);
            $query->where('wajib_pajak_id', $wajibPajak->id);
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => collect($data->items())->map(fn ($op) => $this->formatList($op))->all(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ]);
    }

    public function show(ObjekPajak $objekPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanObjek($objekPajak)) {
            return $forbidden;
        }
        $objekPajak = $this->loadDetail($objekPajak);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->formatDetail($objekPajak),
        ]);
    }

    public function store(SaveObjekPajakRequest $request): JsonResponse
    {
        $validated = $request->validated();
        if ($forbidden = $this->cekKepemilikanWajibPajak((int) $validated['wajib_pajak_id'])) {
            return $forbidden;
        }

        $objekPajak = DB::transaction(function () use ($validated, $request): ObjekPajak {
            $objekPajak = ObjekPajak::query()->create([
                'wajib_pajak_id' => $validated['wajib_pajak_id'],
                'jenis_pajak_id' => $validated['jenis_pajak_id'],
                'kelurahan_id' => $validated['kelurahan_id'],
                'nama_objek' => $validated['nama_objek'],
                'alamat_objek' => $validated['alamat_objek'],
                'no_izin' => $validated['no_izin'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'atribut_tambahan' => $validated['atribut_tambahan'] ?? null,
                'tanggal_mulai' => $validated['tanggal_mulai'] ?? null,
                'tanggal_berhenti' => $validated['tanggal_berhenti'] ?? null,
                'dibuat_oleh' => $request->user()->id,
                'nopd' => null,
                'status' => 'DRAFT',
                'tanggal_pendaftaran' => now(),
            ]);
            $this->catatRiwayatStatus($objekPajak, null, 'DRAFT', null, $request->user()->id);
            $this->recordAudit('OP_CREATE', 'objek_pajaks', $objekPajak->id, null, [
                'wajib_pajak_id' => $objekPajak->wajib_pajak_id,
                'jenis_pajak_id' => $objekPajak->jenis_pajak_id,
                'nama_objek' => $objekPajak->nama_objek,
                'status' => $objekPajak->status,
            ]);

            return $objekPajak;
        }, 3);

        return response()->json([
            'success' => true,
            'message' => 'Objek Pajak berhasil didaftarkan (status: DRAFT).',
            'data' => $this->formatDetail($this->loadDetail($objekPajak)),
        ], 201);
    }

    public function update(SaveObjekPajakRequest $request, ObjekPajak $objekPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanObjek($objekPajak)) {
            return $forbidden;
        }
        if (! in_array($objekPajak->status, ['DRAFT', 'DITOLAK'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Objek Pajak berstatus DRAFT atau DITOLAK yang dapat diubah.',
            ], 422);
        }

        $validated = $request->validated();
        if (array_key_exists('wajib_pajak_id', $validated) && ($forbidden = $this->cekKepemilikanWajibPajak((int) $validated['wajib_pajak_id']))) {
            return $forbidden;
        }

        $sebelum = $this->ringkas($objekPajak);

        $objekPajak->update($validated);

        $this->recordAudit(
            'OP_UPDATE',
            'objek_pajaks',
            $objekPajak->id,
            $sebelum,
            $this->ringkas($objekPajak->refresh()),
        );

        return response()->json([
            'success' => true,
            'message' => 'Objek Pajak berhasil diperbarui.',
            'data' => $this->formatDetail($this->loadDetail($objekPajak)),
        ]);
    }

    public function destroy(ObjekPajak $objekPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanObjek($objekPajak)) {
            return $forbidden;
        }
        if ($objekPajak->status !== 'DRAFT') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Objek Pajak berstatus DRAFT yang dapat dihapus. Untuk OP aktif, gunakan nonaktifkan.',
            ], 422);
        }

        $sebelum = $this->ringkas($objekPajak);
        $lampiranPaths = LampiranObjekPajak::query()->where('objek_pajak_id', $objekPajak->id)->pluck('path_file')->all();
        $objekPajak->delete();
        foreach ($lampiranPaths as $path) {
            Storage::disk('local')->delete($path);
        }

        $this->recordAudit('OP_DELETE', 'objek_pajaks', $objekPajak->id, $sebelum, null);

        return response()->json([
            'success' => true,
            'message' => 'Objek Pajak berhasil dihapus (soft delete).',
        ]);
    }

    public function uploadLampiran(UploadLampiranObjekPajakRequest $request, ObjekPajak $objekPajak): JsonResponse
    {
        $file = $request->file('file');
        $path = $file->store("lampiran_objek_pajak/{$objekPajak->id}", 'local');
        $lampiran = LampiranObjekPajak::query()->create([
            'objek_pajak_id' => $objekPajak->id,
            'uploaded_by' => $request->user()->id,
            'jenis_lampiran' => $request->validated('jenis_lampiran'),
            'nama_file' => basename(str_replace('\\', '/', $file->getClientOriginalName())),
            'path_file' => $path,
            'mime_type' => $file->getMimeType(),
            'ukuran_file' => $file->getSize(),
        ]);
        $this->recordAudit('OP_LAMPIRAN_UPLOAD', 'lampiran_objek_pajaks', $lampiran->id, null, ['objek_pajak_id' => $objekPajak->id]);

        return response()->json(['success' => true, 'message' => 'Lampiran berhasil diunggah.', 'data' => ['id' => $lampiran->id, 'jenis_lampiran' => $lampiran->jenis_lampiran, 'nama_file' => $lampiran->nama_file]], 201);
    }

    public function deleteLampiran(ObjekPajak $objekPajak, LampiranObjekPajak $lampiran): JsonResponse
    {
        abort_unless((int) $lampiran->objek_pajak_id === (int) $objekPajak->id, 404);
        Storage::disk('local')->delete($lampiran->path_file);
        $lampiran->delete();
        $this->recordAudit('OP_LAMPIRAN_DELETE', 'lampiran_objek_pajaks', $lampiran->id);

        return response()->json(['success' => true, 'message' => 'Lampiran berhasil dihapus.']);
    }

    /** Ajukan OP untuk diverifikasi (DRAFT/DITOLAK → MENUNGGU_VERIFIKASI). */
    public function submit(StatusObjekPajakRequest $request, ObjekPajak $objekPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanObjek($objekPajak)) {
            return $forbidden;
        }
        if (! in_array($objekPajak->status, ['DRAFT', 'DITOLAK'], true)) {
            return response()->json(['success' => false, 'message' => 'Hanya Objek Pajak berstatus DRAFT atau DITOLAK yang dapat diajukan.'], 422);
        }
        $this->transitionStatus($objekPajak, 'MENUNGGU_VERIFIKASI', null, $request->user()->id, 'OP_SUBMIT');

        return response()->json(['success' => true, 'message' => 'Objek Pajak berhasil diajukan untuk verifikasi.', 'data' => $this->formatDetail($this->loadDetail($objekPajak))]);
    }

    public function verify(StatusObjekPajakRequest $request, ObjekPajak $objekPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanObjek($objekPajak)) {
            return $forbidden;
        }
        if (! in_array($objekPajak->status, ['DRAFT', 'MENUNGGU_VERIFIKASI'], true)) {
            return response()->json(['success' => false, 'message' => 'Hanya Objek Pajak berstatus DRAFT atau MENUNGGU_VERIFIKASI yang dapat diverifikasi.'], 422);
        }
        if (! $objekPajak->wajibPajak()->where('status', 'AKTIF')->exists()) {
            return response()->json(['success' => false, 'message' => 'Wajib Pajak harus aktif sebelum Objek Pajak diverifikasi.'], 422);
        }

        DB::transaction(function () use ($request, $objekPajak): void {
            $before = $objekPajak->status;
            $beforeNopd = $objekPajak->nopd;
            $objekPajak->update([
                'status' => 'AKTIF',
                'nopd' => $objekPajak->nopd ?: $this->nopd(),
                'diverifikasi_oleh' => $request->user()->id,
                'tanggal_verifikasi' => now(),
                'alasan_penolakan' => null,
            ]);
            $this->catatRiwayatStatus($objekPajak, $before, 'AKTIF', null, $request->user()->id);
            $this->recordAudit('OP_VERIFIKASI', 'objek_pajaks', $objekPajak->id, ['status' => $before, 'nopd' => $beforeNopd], ['status' => 'AKTIF', 'nopd' => $objekPajak->nopd]);
        }, 3);

        return response()->json(['success' => true, 'message' => 'Objek Pajak berhasil diverifikasi dan diaktifkan.', 'data' => $this->formatDetail($this->loadDetail($objekPajak))]);
    }

    public function reject(StatusObjekPajakRequest $request, ObjekPajak $objekPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanObjek($objekPajak)) {
            return $forbidden;
        }
        if (! in_array($objekPajak->status, ['DRAFT', 'MENUNGGU_VERIFIKASI'], true)) {
            return response()->json(['success' => false, 'message' => 'Hanya Objek Pajak berstatus DRAFT atau MENUNGGU_VERIFIKASI yang dapat ditolak.'], 422);
        }
        $this->transitionStatus($objekPajak, 'DITOLAK', $request->validated('alasan'), $request->user()->id, 'OP_TOLAK');

        return response()->json(['success' => true, 'message' => 'Objek Pajak berhasil ditolak.', 'data' => $this->formatDetail($this->loadDetail($objekPajak))]);
    }

    public function nonaktif(StatusObjekPajakRequest $request, ObjekPajak $objekPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanObjek($objekPajak)) {
            return $forbidden;
        }
        if ($objekPajak->status !== 'AKTIF') {
            return response()->json(['success' => false, 'message' => 'Hanya Objek Pajak berstatus AKTIF yang dapat dinonaktifkan.'], 422);
        }
        $this->transitionStatus($objekPajak, 'NONAKTIF', $request->validated('alasan'), $request->user()->id, 'OP_NONAKTIF');

        return response()->json(['success' => true, 'message' => 'Objek Pajak berhasil dinonaktifkan.', 'data' => $this->formatDetail($this->loadDetail($objekPajak))]);
    }

    public function aktifkan(StatusObjekPajakRequest $request, ObjekPajak $objekPajak): JsonResponse
    {
        if ($forbidden = $this->cekKepemilikanObjek($objekPajak)) {
            return $forbidden;
        }
        if ($objekPajak->status !== 'NONAKTIF') {
            return response()->json(['success' => false, 'message' => 'Hanya Objek Pajak berstatus NONAKTIF yang dapat diaktifkan kembali.'], 422);
        }
        $this->transitionStatus($objekPajak, 'AKTIF', null, $request->user()->id, 'OP_AKTIFKAN');

        return response()->json(['success' => true, 'message' => 'Objek Pajak berhasil diaktifkan kembali.', 'data' => $this->formatDetail($this->loadDetail($objekPajak))]);
    }

    public function atribut(AtributObjekPajakRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $atribut = AtributObjekPajak::where('jenis_pajak_id', (int) $validated['jenis_pajak_id'])
            ->where('status', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $atribut->map(fn ($a) => $this->formatAtribut($a))->all(),
        ]);
    }

    // --- Helpers ---

    /** NOPD format: N.26.0000001 (N + 2 digit tahun + 7 digit urut). */
    private function nopd(?int $tahun = null): string
    {
        $tahun ??= (int) now()->format('Y');
        $seq = $this->nextSeq('NOPD', $tahun);

        return sprintf('N.%s.%07d', substr((string) $tahun, -2), $seq);
    }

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

    private function transitionStatus(ObjekPajak $objekPajak, string $status, ?string $reason, int $actorId, string $activity): void
    {
        DB::transaction(function () use ($objekPajak, $status, $reason, $actorId, $activity): void {
            $before = $objekPajak->status;
            $changes = ['status' => $status, 'alasan_penolakan' => $status === 'DITOLAK' ? $reason : null];
            if ($status === 'NONAKTIF') {
                $changes['alasan_nonaktif'] = $reason;
                $changes['tanggal_berhenti'] = today();
            } elseif ($status === 'AKTIF') {
                $changes['alasan_nonaktif'] = null;
                $changes['tanggal_berhenti'] = null;
            }
            $objekPajak->update($changes);
            $this->catatRiwayatStatus($objekPajak, $before, $status, $reason, $actorId);
            $this->recordAudit($activity, 'objek_pajaks', $objekPajak->id, ['status' => $before], ['status' => $status]);
        }, 3);
    }

    private function cekKepemilikanObjek(ObjekPajak $objekPajak): ?JsonResponse
    {
        return $this->cekKepemilikanWajibPajak((int) $objekPajak->wajib_pajak_id);
    }

    private function cekKepemilikanWajibPajak(int $wajibPajakId): ?JsonResponse
    {
        $user = request()->user();
        if ($user?->hasRole('WAJIB_PAJAK')) {
            $wajibPajak = $user->wajibPajak;
            abort_unless($wajibPajak, 403);
            if ((int) $wajibPajak->id !== $wajibPajakId) {
                return response()->json(['success' => false, 'message' => 'Objek Pajak tidak ditemukan.'], 404);
            }
        }

        return null;
    }

    private function loadDetail(ObjekPajak $objekPajak): ObjekPajak
    {
        return $objekPajak->fresh()->load([
            'wajibPajak',
            'jenisPajak',
            'kelurahan.kecamatan',
            'pembuat',
            'verifikator',
            'lampiran',
            'riwayatStatus.pengubah',
        ]);
    }

    /** Catat perubahan status OP ke tabel riwayat_status_objek_pajaks. */
    private function catatRiwayatStatus(
        ObjekPajak $objekPajak,
        ?string $statusSebelumnya,
        string $statusBaru,
        ?string $alasan = null,
        ?int $userId = null,
    ): void {
        RiwayatStatusObjekPajak::create([
            'objek_pajak_id' => $objekPajak->id,
            'diubah_oleh' => $userId ?? auth()->id() ?? $objekPajak->dibuat_oleh,
            'status_sebelumnya' => $statusSebelumnya,
            'status_baru' => $statusBaru,
            'alasan' => $alasan,
        ]);
    }

    /** Ringkasan OP untuk data_sebelum / data_sesudah AuditLog. */
    private function ringkas(ObjekPajak $objekPajak): array
    {
        return [
            'wajib_pajak_id' => $objekPajak->wajib_pajak_id,
            'jenis_pajak_id' => $objekPajak->jenis_pajak_id,
            'kelurahan_id' => $objekPajak->kelurahan_id,
            'nama_objek' => $objekPajak->nama_objek,
            'alamat_objek' => $objekPajak->alamat_objek,
            'no_izin' => $objekPajak->no_izin,
            'status' => $objekPajak->status,
        ];
    }

    private function statusLabel(?string $status): string
    {
        return match ($status) {
            'DRAFT' => 'Draft',
            'MENUNGGU_VERIFIKASI' => 'Menunggu Verifikasi',
            'AKTIF' => 'Aktif',
            'DITOLAK' => 'Ditolak',
            'NONAKTIF' => 'Nonaktif',
            default => (string) $status,
        };
    }

    private function formatList(ObjekPajak $op): array
    {
        return [
            'id' => $op->id,
            'nopd' => $op->nopd,
            'nama_objek' => $op->nama_objek,
            'alamat_objek' => $op->alamat_objek,
            'status' => $op->status,
            'status_label' => $this->statusLabel($op->status),
            'wajib_pajak' => $op->wajibPajak ? [
                'id' => $op->wajibPajak->id,
                'npwpd' => $op->wajibPajak->npwpd,
                'nama_wp' => $op->wajibPajak->nama_wp,
            ] : null,
            'jenis_pajak' => $op->jenisPajak ? [
                'id' => $op->jenisPajak->id,
                'kode_pajak' => $op->jenisPajak->kode_pajak,
                'nama_pajak' => $op->jenisPajak->nama_pajak,
            ] : null,
            'kelurahan' => $op->kelurahan ? [
                'id' => $op->kelurahan->id,
                'nama' => $op->kelurahan->nama_kelurahan,
                'kecamatan' => $op->kelurahan->kecamatan?->nama_kecamatan,
            ] : null,
            'tanggal_pendaftaran' => $op->tanggal_pendaftaran?->toIso8601String(),
        ];
    }

    private function formatDetail(ObjekPajak $op): array
    {
        return [
            'id' => $op->id,
            'nopd' => $op->nopd,
            'wajib_pajak_id' => $op->wajib_pajak_id,
            'jenis_pajak_id' => $op->jenis_pajak_id,
            'kelurahan_id' => $op->kelurahan_id,
            'nama_objek' => $op->nama_objek,
            'alamat_objek' => $op->alamat_objek,
            'no_izin' => $op->no_izin,
            'latitude' => $op->latitude,
            'longitude' => $op->longitude,
            'atribut_tambahan' => $op->atribut_tambahan,
            'tanggal_mulai' => $op->tanggal_mulai?->toDateString(),
            'tanggal_berhenti' => $op->tanggal_berhenti?->toDateString(),
            'status' => $op->status,
            'status_label' => $this->statusLabel($op->status),
            'tanggal_pendaftaran' => $op->tanggal_pendaftaran?->toIso8601String(),
            'tanggal_verifikasi' => $op->tanggal_verifikasi?->toIso8601String(),
            'alasan_penolakan' => $op->alasan_penolakan,
            'alasan_nonaktif' => $op->alasan_nonaktif,
            'wajib_pajak' => $op->wajibPajak ? [
                'id' => $op->wajibPajak->id,
                'npwpd' => $op->wajibPajak->npwpd,
                'nama_wp' => $op->wajibPajak->nama_wp,
                'status' => $op->wajibPajak->status,
            ] : null,
            'jenis_pajak' => $op->jenisPajak ? [
                'id' => $op->jenisPajak->id,
                'kode_pajak' => $op->jenisPajak->kode_pajak,
                'nama_pajak' => $op->jenisPajak->nama_pajak,
            ] : null,
            'kelurahan' => $op->kelurahan ? [
                'id' => $op->kelurahan->id,
                'nama' => $op->kelurahan->nama_kelurahan,
                'kecamatan' => $op->kelurahan->kecamatan?->nama_kecamatan,
            ] : null,
            'pembuat' => $op->pembuat ? ['id' => $op->pembuat->id, 'name' => $op->pembuat->name] : null,
            'verifikator' => $op->verifikator ? ['id' => $op->verifikator->id, 'name' => $op->verifikator->name] : null,
            'lampiran' => $op->lampiran->map(fn ($l) => [
                'id' => $l->id,
                'jenis_lampiran' => $l->jenis_lampiran,
                'nama_file' => $l->nama_file,
                'mime_type' => $l->mime_type,
                'ukuran_file' => $l->ukuran_file,
            ])->all(),
            'riwayat_status' => $op->riwayatStatus->map(fn ($r) => [
                'id' => $r->id,
                'status_sebelumnya' => $r->status_sebelumnya,
                'status_baru' => $r->status_baru,
                'alasan' => $r->alasan,
                'user' => $r->pengubah ? $r->pengubah->name : null,
                'waktu' => $r->created_at?->toIso8601String(),
            ])->all(),
            'atribut_master' => $this->atributMaster($op->jenis_pajak_id),
        ];
    }

    /** Daftar atribut master aktif untuk jenis pajak OP. */
    private function atributMaster(?int $jenisPajakId): array
    {
        if ($jenisPajakId === null) {
            return [];
        }

        return AtributObjekPajak::where('jenis_pajak_id', $jenisPajakId)
            ->where('status', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn ($a) => $this->formatAtribut($a))
            ->all();
    }

    private function formatAtribut(AtributObjekPajak $a): array
    {
        return [
            'id' => $a->id,
            'jenis_pajak_id' => $a->jenis_pajak_id,
            'kode_atribut' => $a->kode_atribut,
            'nama_atribut' => $a->nama_atribut,
            'tipe_data' => $a->tipe_data,
            'satuan' => $a->satuan,
            'wajib_diisi' => $a->wajib_diisi,
            'aturan_validasi' => $a->aturan_validasi,
            'urutan' => $a->urutan,
            'status' => $a->status,
        ];
    }
}
