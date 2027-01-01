<?php

namespace Database\Seeders;

use App\Models\AturanDenda;
use App\Models\Billing;
use App\Models\KetetapanPajak;
use App\Models\ObjekPajak;
use App\Models\Stpd;
use Carbon\Carbon;
use Database\Seeders\Concerns\FindsPajakData;
use Database\Seeders\Concerns\HasNomorDokumen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh billing tahun sebelumnya dari seluruh sumber dokumen
 * (SPTPD, ketetapan/SKPD, STPD) dengan status LUNAS / BELUM_BAYAR / DIBATALKAN.
 */
class BillingSeeder extends Seeder
{
    use FindsPajakData;
    use HasNomorDokumen;

    public function run(): void
    {
        $tahun = (int) now()->year - 1;
        $adminId = DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');

        $this->seedBillingSptpd($tahun, $adminId);
        $this->seedBillingKetetapan($adminId);
        $this->seedBillingStpd($adminId);
    }

    /** Billing dari SPTPD SELF: [kode pajak, bulan, revisi, status, bulan denda]. */
    private function seedBillingSptpd(int $tahun, ?int $adminId): void
    {
        $peta = [
            ['PBJT-MAKMIN', 1, 1, 'LUNAS', 0],
            ['PBJT-MAKMIN', 2, 1, 'LUNAS', 0],
            ['PBJT-MAKMIN', 3, 1, 'LUNAS', 0],
            ['PBJT-MAKMIN', 4, 1, 'LUNAS', 0],
            ['PBJT-MAKMIN', 5, 1, 'LUNAS', 0],
            ['PBJT-HOTEL', 1, 1, 'LUNAS', 0],
            ['PBJT-HOTEL', 2, 1, 'LUNAS', 0],
            ['PBJT-HIBURAN', 1, 1, 'LUNAS', 0],
            ['PBJT-HIBURAN', 2, 1, 'DIBATALKAN', 0],
            ['PBJT-HIBURAN', 2, 2, 'BELUM_BAYAR', 0],
            ['PBJT-PARKIR', 1, 1, 'LUNAS', 2],
            ['PBJT-PARKIR', 2, 1, 'BELUM_BAYAR', 0],
            ['PBJT-LISTRIK', 1, 1, 'BELUM_BAYAR', 0],
            ['MBLB', 1, 1, 'LUNAS', 0],
            ['WALET', 1, 1, 'LUNAS', 0],
        ];

        foreach ($peta as [$kodePajak, $bulan, $revisi, $status, $bulanDenda]) {
            $sptpd = $this->sptpd($kodePajak, $tahun, $bulan, $revisi);
            if (! $sptpd) {
                continue;
            }

            $this->pastikanBilling(
                ['sptpd_id' => $sptpd->id],
                $sptpd->wajib_pajak_id,
                $sptpd->objek_pajak_id,
                $sptpd->jenis_pajak_id,
                (float) $sptpd->pajak_terutang,
                $status,
                $bulanDenda,
                Carbon::parse($sptpd->tanggal_lapor),
                Carbon::parse($sptpd->tanggal_jatuh_tempo),
                $adminId,
            );
        }
    }

    /** Billing dari ketetapan pajak (SKPD / SKPD Kurang Bayar). */
    private function seedBillingKetetapan(?int $adminId): void
    {
        foreach (KetetapanPajak::orderBy('id')->get() as $ketetapan) {
            [$status, $bulanDenda] = match (true) {
                // Ketetapan pembetulan menggantikan billing ketetapan lama.
                $ketetapan->ketetapan_sebelumnya_id !== null => ['LUNAS', 0],
                $ketetapan->status === 'DIPERBAIKI' => ['DIBATALKAN', 0],
                default => ['BELUM_BAYAR', 2],
            };

            $this->pastikanBilling(
                ['ketetapan_pajak_id' => $ketetapan->id],
                $ketetapan->wajib_pajak_id,
                $ketetapan->objek_pajak_id,
                $ketetapan->jenis_pajak_id,
                (float) $ketetapan->total_ketetapan,
                $status,
                $bulanDenda,
                Carbon::parse($ketetapan->tanggal_ketetapan)->setTime(9, 0),
                Carbon::parse($ketetapan->tanggal_jatuh_tempo),
                $adminId,
            );
        }
    }

    /** Billing dari STPD (kekurangan pajak hasil pemeriksaan SPTPD). */
    private function seedBillingStpd(?int $adminId): void
    {
        foreach (Stpd::orderBy('id')->get() as $stpd) {
            $kodePajak = ObjekPajak::find($stpd->objek_pajak_id)
                ?->jenisPajak
                ?->kode_pajak;

            // STPD MBLB sudah dibayar, STPD Parkir masih belum bayar.
            $status = $kodePajak === 'MBLB' ? 'LUNAS' : 'BELUM_BAYAR';

            $this->pastikanBilling(
                ['stpd_id' => $stpd->id],
                $stpd->wajib_pajak_id,
                $stpd->objek_pajak_id,
                (int) ObjekPajak::find($stpd->objek_pajak_id)?->jenis_pajak_id,
                (float) $stpd->total_tagihan,
                $status,
                0,
                Carbon::parse($stpd->tanggal_terbit)->setTime(10, 0),
                Carbon::parse($stpd->tanggal_jatuh_tempo),
                $adminId,
            );
        }
    }

    /** Buat billing bila belum ada berdasarkan kunci sumbernya (idempotent). */
    private function pastikanBilling(
        array $sumber,
        int $wajibPajakId,
        int $objekPajakId,
        int $jenisPajakId,
        float $pokok,
        string $status,
        int $bulanDenda,
        Carbon $tanggalTerbit,
        Carbon $jatuhTempo,
        ?int $dibuatOleh,
    ): Billing {
        $existing = Billing::where($sumber)->first();
        if ($existing) {
            return $existing;
        }

        $pokok = round($pokok, 2);
        $denda = $bulanDenda > 0
            ? $this->hitungDenda($jenisPajakId, $pokok, $bulanDenda)
            : 0.0;

        return Billing::create($sumber + [
            'wajib_pajak_id' => $wajibPajakId,
            'objek_pajak_id' => $objekPajakId,
            'kode_billing' => $this->kodeBilling($tanggalTerbit),
            'jumlah_pokok' => $pokok,
            'jumlah_denda' => $denda,
            'jumlah_total' => round($pokok + $denda, 2),
            'tanggal_terbit' => $tanggalTerbit,
            'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
            'masa_berlaku' => $jatuhTempo->copy()->addDays(30)->endOfDay(),
            'status' => $status,
            'dibuat_oleh' => $dibuatOleh,
        ]);
    }

    /** Hitung denda: persentase per bulan × bulan keterlambatan (dengan batas maksimal). */
    private function hitungDenda(int $jenisPajakId, float $pokok, int $bulan): float
    {
        $aturan = AturanDenda::where('jenis_pajak_id', $jenisPajakId)
            ->orderBy('tanggal_mulai')
            ->first();

        if (! $aturan) {
            return 0.0;
        }

        $persentase = (float) $aturan->persentase_per_bulan * $bulan;

        if ($aturan->batas_maksimal_persentase !== null) {
            $persentase = min($persentase, (float) $aturan->batas_maksimal_persentase);
        }

        $nominal = round($pokok * $persentase / 100, 2);

        if ($aturan->batas_maksimal_nominal !== null) {
            $nominal = min($nominal, (float) $aturan->batas_maksimal_nominal);
        }

        return $nominal;
    }
}
