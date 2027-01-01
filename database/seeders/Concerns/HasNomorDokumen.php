<?php

namespace Database\Seeders\Concerns;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Pembuat nomor dokumen untuk seeder.
 * Meniru format yang dipakai controller agar data contoh konsisten
 * dengan nomor yang nanti diterbitkan aplikasi.
 */
trait HasNomorDokumen
{
    /** Format umum: PREFIX/TAHUN/000001 (SPTPD, SKPD, STPD, PDT, TRX, STS). */
    protected function nomorDokumen(string $prefix, int $tahun): string
    {
        $seq = $this->nextSeq($prefix, $tahun);

        return sprintf('%s/%d/%06d', $prefix, $tahun, $seq);
    }

    /** Kode billing 15 digit: 8 + yymmdd (6 digit) + urut 8 digit. */
    protected function kodeBilling(CarbonInterface $tanggal): string
    {
        $seq = $this->nextSeq('BILLING', (int) $tanggal->format('Y'));

        return sprintf('8%s%08d', $tanggal->format('ymd'), $seq);
    }

    /** Nomor urut berikutnya untuk jenis dokumen + tahun tertentu. */
    protected function nextSeq(string $jenisDokumen, int $tahun): int
    {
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
}
