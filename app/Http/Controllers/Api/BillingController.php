<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AturanDenda;
use App\Models\Billing;
use App\Models\RiwayatDenda;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Billing::with(['wajibPajak', 'objekPajak.jenisPajak'])->orderByDesc('tanggal_terbit');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('wajib_pajak_id')) {
            $query->where('wajib_pajak_id', (int) $request->wajib_pajak_id);
        }
        if ($request->filled('jenis_pajak_id')) {
            $query->whereHas('objekPajak', fn ($q) => $q->where('jenis_pajak_id', (int) $request->jenis_pajak_id));
        }
        if ($request->filled('tanggal_dari')) {
            $query->whereDate('tanggal_terbit', '>=', $request->tanggal_dari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal_terbit', '<=', $request->tanggal_sampai);
        }
        if ($request->filled('search')) {
            $q = strtolower(trim((string) $request->search));
            $query->where(function ($w) use ($q) {
                $w->whereRaw('LOWER(kode_billing) LIKE ?', ["%{$q}%"])
                    ->orWhereHas('wajibPajak', function ($wp) use ($q) {
                        $wp->whereRaw('LOWER(nama_wp) LIKE ?', ["%{$q}%"])
                            ->orWhereRaw('LOWER(COALESCE(npwpd, "")) LIKE ?', ["%{$q}%"]);
                    });
            });
        }

        // Wajib Pajak hanya boleh melihat billing miliknya sendiri.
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
            'data' => collect($data->items())->map(fn (Billing $b) => $this->format($b, true))->all(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, Billing $billing): JsonResponse
    {
        $billing->load([
            'wajibPajak',
            'objekPajak.jenisPajak',
            'sptpd',
            'ketetapanPajak',
            'stpd',
            'pembayarans.metodePembayaran',
            'riwayatDendas',
        ]);

        $user = $request->user();
        if ($user->hasRole('WAJIB_PAJAK')) {
            $wajibPajak = $user->wajibPajak;
            abort_unless($wajibPajak, 403);
            if ((int) $billing->wajib_pajak_id !== (int) $wajibPajak->id) {
                return response()->json(['success' => false, 'message' => 'Billing tidak ditemukan.'], 404);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->format($billing, true),
        ]);
    }

    private function format(Billing $billing, bool $sertakanPreview = false): array
    {
        $result = [
            'id' => $billing->id,
            'wajib_pajak_id' => $billing->wajib_pajak_id,
            'objek_pajak_id' => $billing->objek_pajak_id,
            'sptpd_id' => $billing->sptpd_id,
            'ketetapan_pajak_id' => $billing->ketetapan_pajak_id,
            'stpd_id' => $billing->stpd_id,
            'kode_billing' => $billing->kode_billing,
            'jumlah_pokok' => (float) $billing->jumlah_pokok,
            'jumlah_denda' => (float) $billing->jumlah_denda,
            'jumlah_total' => (float) $billing->jumlah_total,
            'tanggal_terbit' => $billing->tanggal_terbit?->toIso8601String(),
            'tanggal_jatuh_tempo' => $billing->tanggal_jatuh_tempo?->toDateString(),
            'masa_berlaku' => $billing->masa_berlaku?->toIso8601String(),
            'status' => $billing->status,
            'wajib_pajak' => $billing->wajibPajak ? [
                'id' => $billing->wajibPajak->id,
                'npwpd' => $billing->wajibPajak->npwpd,
                'nama_wp' => $billing->wajibPajak->nama_wp,
                'no_hp' => $billing->wajibPajak->no_hp,
            ] : null,
            'objek_pajak' => $billing->objekPajak ? [
                'id' => $billing->objekPajak->id,
                'nopd' => $billing->objekPajak->nopd,
                'nama_objek' => $billing->objekPajak->nama_objek,
                'jenis_pajak' => $billing->objekPajak->jenisPajak ? [
                    'id' => $billing->objekPajak->jenisPajak->id,
                    'kode_pajak' => $billing->objekPajak->jenisPajak->kode_pajak,
                    'nama_pajak' => $billing->objekPajak->jenisPajak->nama_pajak,
                ] : null,
            ] : null,
        ];

        if ($sertakanPreview) {
            $result['denda_preview'] = $billing->status === 'BELUM_BAYAR'
                ? $this->hitungDendaBilling($billing)['nominal']
                : 0.0;
        }

        if ($billing->relationLoaded('riwayatDendas')) {
            $result['riwayat_dendas'] = $billing->riwayatDendas->map(fn ($r) => [
                'id' => $r->id,
                'aturan_denda_id' => $r->aturan_denda_id,
                'bulan_keterlambatan' => $r->bulan_keterlambatan,
                'dasar_perhitungan' => (float) $r->dasar_perhitungan,
                'persentase_snapshot' => (float) $r->persentase_snapshot,
                'nominal_denda' => (float) $r->nominal_denda,
                'tanggal_perhitungan' => $r->tanggal_perhitungan?->toIso8601String(),
            ])->all();
        }

        if ($billing->relationLoaded('pembayarans')) {
            $result['pembayarans'] = $billing->pembayarans->map(fn ($p) => [
                'id' => $p->id,
                'nomor_transaksi' => $p->nomor_transaksi,
                'nomor_sts' => $p->nomor_sts,
                'metode_pembayaran_id' => $p->metode_pembayaran_id,
                'metode_pembayaran' => $p->metodePembayaran ? [
                    'id' => $p->metodePembayaran->id,
                    'kode_metode' => $p->metodePembayaran->kode_metode,
                    'nama_metode' => $p->metodePembayaran->nama_metode,
                ] : null,
                'kasir_id' => $p->kasir_id,
                'jumlah_bayar' => (float) $p->jumlah_bayar,
                'referensi_transaksi' => $p->referensi_transaksi,
                'tanggal_bayar' => $p->tanggal_bayar?->toIso8601String(),
                'status' => $p->status,
            ])->all();
        }

        return $result;
    }

    /**
     * Hitung denda untuk sebuah billing pada tanggal tertentu (default hari ini).
     *
     * @return array{terlambat: bool, hari_terlambat: int, bulan: int, persentase: float, nominal: float, aturan_denda_id: ?int, dasar: float}
     */
    private function hitungDendaBilling(Billing $billing, ?CarbonInterface $tanggal = null): array
    {
        $tanggal = $tanggal ? Carbon::parse($tanggal) : now();
        $dasar = (float) $billing->jumlah_pokok;

        $kosong = [
            'terlambat' => false, 'hari_terlambat' => 0, 'bulan' => 0,
            'persentase' => 0.0, 'nominal' => 0.0, 'aturan_denda_id' => null, 'dasar' => $dasar,
        ];

        if ($billing->status !== 'BELUM_BAYAR' || ! $billing->tanggal_jatuh_tempo) {
            return $kosong;
        }

        $jatuhTempo = Carbon::parse($billing->tanggal_jatuh_tempo)->startOfDay();
        $hariTerlambat = $jatuhTempo->diffInDays($tanggal->copy()->startOfDay(), false);

        if ($hariTerlambat <= 0) {
            return $kosong;
        }

        $jenisPajakId = $billing->objekPajak?->jenis_pajak_id;
        if (! $jenisPajakId) {
            return $kosong;
        }

        $aturan = AturanDenda::query()
            ->where('jenis_pajak_id', $jenisPajakId)
            ->whereDate('tanggal_mulai', '<=', $tanggal->toDateString())
            ->where(function ($q) use ($tanggal) {
                $q->whereNull('tanggal_akhir')->orWhereDate('tanggal_akhir', '>=', $tanggal->toDateString());
            })
            ->orderByDesc('tanggal_mulai')
            ->first();

        if (! $aturan) {
            return $kosong;
        }

        if ($hariTerlambat <= (int) $aturan->masa_tenggang_hari) {
            return $kosong;
        }

        $bulan = (int) ceil($hariTerlambat / 30);
        $persentase = (float) $aturan->persentase_per_bulan * $bulan;

        if ($aturan->batas_maksimal_persentase !== null) {
            $persentase = min($persentase, (float) $aturan->batas_maksimal_persentase);
        }

        $nominal = round($dasar * $persentase / 100, 2);

        if ($aturan->batas_maksimal_nominal !== null) {
            $nominal = min($nominal, (float) $aturan->batas_maksimal_nominal);
        }

        return [
            'terlambat' => $nominal > 0,
            'hari_terlambat' => $hariTerlambat,
            'bulan' => $bulan,
            'persentase' => round($persentase, 4),
            'nominal' => $nominal,
            'aturan_denda_id' => $aturan->id,
            'dasar' => $dasar,
        ];
    }

    /**
     * Hitung denda lalu simpan ke billing (jumlah_denda, jumlah_total) dan
     * catat ke riwayat_dendas. Hanya berlaku untuk billing BELUM_BAYAR.
     */
    private function terapkanDendaKeBilling(Billing $billing, ?CarbonInterface $tanggal = null): array
    {
        $hasil = $this->hitungDendaBilling($billing, $tanggal);

        if (! $hasil['terlambat']) {
            return $hasil;
        }

        DB::transaction(function () use ($billing, $hasil, $tanggal) {
            $billing->update([
                'jumlah_denda' => $hasil['nominal'],
                'jumlah_total' => round((float) $billing->jumlah_pokok + $hasil['nominal'], 2),
            ]);

            $tanggalHitungan = $tanggal ? Carbon::parse($tanggal) : now();

            $terakhir = RiwayatDenda::where('billing_id', $billing->id)
                ->orderByDesc('id')
                ->first();

            // Hindari mencatat baris baru bila nominal dan tanggal hitung sama.
            if ($terakhir
                && (float) $terakhir->nominal_denda === $hasil['nominal']
                && $terakhir->tanggal_perhitungan?->toDateString() === $tanggalHitungan->toDateString()) {
                return;
            }

            RiwayatDenda::create([
                'billing_id' => $billing->id,
                'aturan_denda_id' => $hasil['aturan_denda_id'],
                'bulan_keterlambatan' => $hasil['bulan'],
                'dasar_perhitungan' => $hasil['dasar'],
                'persentase_snapshot' => $hasil['persentase'],
                'nominal_denda' => $hasil['nominal'],
                'tanggal_perhitungan' => $tanggalHitungan,
            ]);
        });

        return $hasil;
    }
}
