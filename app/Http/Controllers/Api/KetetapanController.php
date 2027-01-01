<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KetetapanPajak;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KetetapanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = KetetapanPajak::with([
            'wajibPajak',
            'objekPajak',
            'jenisPajak',
            'periodePajak',
            'billing',
        ])->orderByDesc('created_at');

        $user = $request->user();
        if ($user->hasRole('WAJIB_PAJAK')) {
            $wajibPajak = $user->wajibPajak;
            abort_unless($wajibPajak, 403);
            $query->where('wajib_pajak_id', $wajibPajak->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('jenis_ketetapan')) {
            $query->where('jenis_ketetapan', $request->jenis_ketetapan);
        }
        if ($request->filled('jenis_pajak_id')) {
            $query->where('jenis_pajak_id', (int) $request->jenis_pajak_id);
        }
        if ($request->filled('wajib_pajak_id')) {
            $query->where('wajib_pajak_id', (int) $request->wajib_pajak_id);
        }
        if ($request->filled('tanggal_dari')) {
            $query->whereDate('tanggal_ketetapan', '>=', $request->tanggal_dari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal_ketetapan', '<=', $request->tanggal_sampai);
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => collect($data->items())->map(fn (KetetapanPajak $k) => $this->formatList($k))->all(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, KetetapanPajak $ketetapanPajak): JsonResponse
    {
        $user = $request->user();
        if ($user->hasRole('WAJIB_PAJAK')) {
            $wajibPajak = $user->wajibPajak;
            abort_unless($wajibPajak, 403);
            if ((int) $ketetapanPajak->wajib_pajak_id !== (int) $wajibPajak->id) {
                return response()->json(['success' => false, 'message' => 'Ketetapan tidak ditemukan.'], 404);
            }
        }

        $ketetapanPajak->load([
            'wajibPajak',
            'objekPajak',
            'jenisPajak',
            'periodePajak',
            'penetap',
            'billing.pembayarans',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->formatDetail($ketetapanPajak),
        ]);
    }

    private function formatList(KetetapanPajak $k): array
    {
        return [
            'id' => $k->id,
            'nomor_ketetapan' => $k->nomor_ketetapan,
            'jenis_ketetapan' => $k->jenis_ketetapan,
            'status' => $k->status,
            'dasar_pengenaan' => $k->dasar_pengenaan,
            'tarif_snapshot' => $k->tarif_snapshot,
            'jenis_tarif_snapshot' => $k->jenis_tarif_snapshot,
            'pajak_pokok' => $k->pajak_pokok,
            'total_ketetapan' => $k->total_ketetapan,
            'tanggal_ketetapan' => $k->tanggal_ketetapan?->toDateString(),
            'tanggal_jatuh_tempo' => $k->tanggal_jatuh_tempo?->toDateString(),
            'nama_penandatangan' => $k->nama_penandatangan,
            'jabatan_penandatangan' => $k->jabatan_penandatangan,
            'dikunci_pada' => $k->dikunci_pada?->toIso8601String(),
            'wajib_pajak' => $k->wajibPajak ? [
                'id' => $k->wajibPajak->id,
                'npwpd' => $k->wajibPajak->npwpd,
                'nama_wp' => $k->wajibPajak->nama_wp,
            ] : null,
            'objek_pajak' => $k->objekPajak ? [
                'id' => $k->objekPajak->id,
                'nopd' => $k->objekPajak->nopd,
                'nama_objek' => $k->objekPajak->nama_objek,
            ] : null,
            'jenis_pajak' => $k->jenisPajak ? [
                'id' => $k->jenisPajak->id,
                'kode_pajak' => $k->jenisPajak->kode_pajak,
                'nama_pajak' => $k->jenisPajak->nama_pajak,
            ] : null,
            'periode_pajak' => $k->periodePajak ? [
                'id' => $k->periodePajak->id,
                'kode_periode' => $k->periodePajak->kode_periode,
            ] : null,
            'billing' => $k->billing ? [
                'id' => $k->billing->id,
                'kode_billing' => $k->billing->kode_billing,
                'jumlah_total' => $k->billing->jumlah_total,
                'tanggal_jatuh_tempo' => $k->billing->tanggal_jatuh_tempo?->toDateString(),
                'status' => $k->billing->status,
            ] : null,
        ];
    }

    private function formatDetail(KetetapanPajak $k): array
    {
        return [
            'id' => $k->id,
            'nomor_ketetapan' => $k->nomor_ketetapan,
            'jenis_ketetapan' => $k->jenis_ketetapan,
            'status' => $k->status,
            'dasar_pengenaan' => $k->dasar_pengenaan,
            'jenis_tarif_snapshot' => $k->jenis_tarif_snapshot,
            'tarif_snapshot' => $k->tarif_snapshot,
            'pajak_pokok' => $k->pajak_pokok,
            'total_ketetapan' => $k->total_ketetapan,
            'perhitungan_snapshot' => $k->perhitungan_snapshot,
            'tanggal_ketetapan' => $k->tanggal_ketetapan?->toDateString(),
            'tanggal_jatuh_tempo' => $k->tanggal_jatuh_tempo?->toDateString(),
            'nama_penandatangan' => $k->nama_penandatangan,
            'jabatan_penandatangan' => $k->jabatan_penandatangan,
            'dikunci_pada' => $k->dikunci_pada?->toIso8601String(),
            'catatan' => $k->catatan,
            'pendataan_objek_id' => $k->pendataan_objek_id,
            'path_dokumen' => $k->path_dokumen,
            'wajib_pajak' => $k->wajibPajak ? [
                'id' => $k->wajibPajak->id,
                'npwpd' => $k->wajibPajak->npwpd,
                'nama_wp' => $k->wajibPajak->nama_wp,
            ] : null,
            'objek_pajak' => $k->objekPajak ? [
                'id' => $k->objekPajak->id,
                'nopd' => $k->objekPajak->nopd,
                'nama_objek' => $k->objekPajak->nama_objek,
                'alamat_objek' => $k->objekPajak->alamat_objek,
            ] : null,
            'jenis_pajak' => $k->jenisPajak ? [
                'id' => $k->jenisPajak->id,
                'kode_pajak' => $k->jenisPajak->kode_pajak,
                'nama_pajak' => $k->jenisPajak->nama_pajak,
                'metode_penetapan' => $k->jenisPajak->metode_penetapan,
            ] : null,
            'periode_pajak' => $k->periodePajak ? [
                'id' => $k->periodePajak->id,
                'kode_periode' => $k->periodePajak->kode_periode,
                'tanggal_mulai' => $k->periodePajak->tanggal_mulai?->toDateString(),
                'tanggal_akhir' => $k->periodePajak->tanggal_akhir?->toDateString(),
            ] : null,
            'penetap' => $k->penetap ? ['id' => $k->penetap->id, 'name' => $k->penetap->name] : null,
            'billing' => $k->billing ? [
                'id' => $k->billing->id,
                'kode_billing' => $k->billing->kode_billing,
                'jumlah_pokok' => $k->billing->jumlah_pokok,
                'jumlah_denda' => $k->billing->jumlah_denda,
                'jumlah_total' => $k->billing->jumlah_total,
                'tanggal_terbit' => $k->billing->tanggal_terbit?->toIso8601String(),
                'tanggal_jatuh_tempo' => $k->billing->tanggal_jatuh_tempo?->toDateString(),
                'status' => $k->billing->status,
                'pembayarans' => $k->billing->relationLoaded('pembayarans')
                    ? $k->billing->pembayarans->map(fn ($p) => [
                        'id' => $p->id,
                        'jumlah_bayar' => $p->jumlah_bayar,
                        'status' => $p->status,
                    ])->all()
                    : [],
            ] : null,
        ];
    }
}
