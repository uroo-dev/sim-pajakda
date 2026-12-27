<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class NomorDokumenService
{
    /**
     * Mengambil nomor dokumen berurutan secara aman untuk request bersamaan.
     * Contoh hasil: NPWPD/2026/000001
     */
    public function generate(string $jenisDokumen, ?int $tahun = null): string
    {
        $tahun ??= (int) now()->format('Y');

        if ($jenisDokumen === '') {
            throw new InvalidArgumentException('Jenis dokumen wajib diisi.');
        }

        return DB::transaction(function () use ($jenisDokumen, $tahun): string {
            DB::table('nomor_dokumens')->insertOrIgnore([
                'jenis_dokumen' => $jenisDokumen,
                'tahun' => $tahun,
                'prefix' => $jenisDokumen,
                'nomor_terakhir' => 0,
                'panjang_nomor' => 6,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $counter = DB::table('nomor_dokumens')
                ->where('jenis_dokumen', $jenisDokumen)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                throw new \RuntimeException('Counter nomor dokumen gagal dibuat.');
            }

            $next = (int) $counter->nomor_terakhir + 1;

            DB::table('nomor_dokumens')
                ->where('id', $counter->id)
                ->update([
                    'nomor_terakhir' => $next,
                    'updated_at' => now(),
                ]);

            $prefix = $counter->prefix ?: $jenisDokumen;
            $length = max(1, (int) $counter->panjang_nomor);

            return sprintf('%s/%d/%0'.$length.'d', $prefix, $tahun, $next);
        }, 3);
    }
}
