<?php

namespace Database\Seeders\Concerns;

use App\Models\Billing;
use App\Models\JenisPajak;
use App\Models\ObjekPajak;
use App\Models\PeriodePajak;
use App\Models\Sptpd;

/**
 * Pencarian data pajak yang sering dipakai seeder transaksi.
 * Semua helper memakai objek pajak aktif pertama untuk jenis pajak terkait,
 * sama seperti data yang dibuat seeder master.
 */
trait FindsPajakData
{
    protected function jenisPajak(string $kodePajak): ?JenisPajak
    {
        return JenisPajak::where('kode_pajak', $kodePajak)->first();
    }

    protected function objekPajakAktif(string $kodePajak): ?ObjekPajak
    {
        $jenisPajak = $this->jenisPajak($kodePajak);
        if (! $jenisPajak) {
            return null;
        }

        return ObjekPajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('status', 'AKTIF')
            ->orderBy('id')
            ->first();
    }

    protected function periodePajak(string $kodePajak, int $tahun, ?int $bulan = null): ?PeriodePajak
    {
        $jenisPajak = $this->jenisPajak($kodePajak);
        if (! $jenisPajak) {
            return null;
        }

        $kodePeriode = $bulan === null
            ? sprintf('%04d', $tahun)
            : sprintf('%04d-%02d', $tahun, $bulan);

        return PeriodePajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('kode_periode', $kodePeriode)
            ->first();
    }

    protected function sptpd(string $kodePajak, int $tahun, ?int $bulan = null, int $revisi = 1): ?Sptpd
    {
        $objekPajak = $this->objekPajakAktif($kodePajak);
        $periode = $this->periodePajak($kodePajak, $tahun, $bulan);

        if (! $objekPajak || ! $periode) {
            return null;
        }

        return Sptpd::where('objek_pajak_id', $objekPajak->id)
            ->where('periode_pajak_id', $periode->id)
            ->where('nomor_revisi', $revisi)
            ->first();
    }

    protected function billingSptpd(string $kodePajak, int $tahun, ?int $bulan = null, int $revisi = 1): ?Billing
    {
        $sptpd = $this->sptpd($kodePajak, $tahun, $bulan, $revisi);

        return $sptpd ? Billing::where('sptpd_id', $sptpd->id)->first() : null;
    }
}
