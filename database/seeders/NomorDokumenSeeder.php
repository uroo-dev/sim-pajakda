<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Menyelaraskan counter nomor dokumen dengan data yang sudah ada
 * (tahun berjalan dan tahun sebelumnya) agar penerbitan nomor berikutnya
 * tidak bentrok dengan data hasil seeder.
 */
class NomorDokumenSeeder extends Seeder
{
    public function run(): void
    {
        $tahunBerjalan = (int) now()->year;

        $maksPerJenis = [
            'NPWPD' => $this->maksNpwpd(),
            'NOPD' => $this->maksNopd(),
            'SPTPD' => $this->maksNomorUmum('sptpds', 'nomor_sptpd'),
            'SKPD' => $this->maksNomorUmum('ketetapan_pajaks', 'nomor_ketetapan'),
            'STPD' => $this->maksNomorUmum('stpds', 'nomor_stpd'),
            'PDT' => $this->maksNomorUmum('pendataan_objeks', 'nomor_pendataan'),
            'TRX' => $this->maksNomorUmum('pembayarans', 'nomor_transaksi'),
            'STS' => $this->maksNomorUmum('pembayarans', 'nomor_sts'),
            'BILLING' => $this->maksBilling(),
        ];

        foreach ($maksPerJenis as $jenisDokumen => $perTahun) {
            $panjangNomor = in_array($jenisDokumen, ['NPWPD', 'NOPD'], true) ? 7 : 6;

            // Pastikan baris tahun berjalan selalu ada walaupun belum ada dokumen.
            if (! isset($perTahun[$tahunBerjalan])) {
                $perTahun[$tahunBerjalan] = 0;
            }

            foreach ($perTahun as $tahun => $maksData) {
                $existing = DB::table('nomor_dokumens')
                    ->where('jenis_dokumen', $jenisDokumen)
                    ->where('tahun', $tahun)
                    ->first();

                $nomorTerakhir = max((int) ($existing->nomor_terakhir ?? 0), (int) $maksData);

                DB::table('nomor_dokumens')->updateOrInsert(
                    ['jenis_dokumen' => $jenisDokumen, 'tahun' => $tahun],
                    [
                        'prefix' => $jenisDokumen,
                        'nomor_terakhir' => $nomorTerakhir,
                        'panjang_nomor' => $panjangNomor,
                        'created_at' => $existing->created_at ?? now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    /** @return array<int, int> map tahun => nomor urut maksimal */
    private function maksNpwpd(): array
    {
        return $this->parseKolom('wajib_pajaks', 'npwpd', function (string $nilai): ?array {
            $parts = explode('.', $nilai);
            if (count($parts) < 3) {
                return null;
            }

            return [2000 + (int) $parts[1], (int) $parts[2]];
        });
    }

    /** @return array<int, int> map tahun => nomor urut maksimal */
    private function maksNopd(): array
    {
        return $this->parseKolom('objek_pajaks', 'nopd', function (string $nilai): ?array {
            $parts = explode('.', $nilai);
            if (count($parts) < 3) {
                return null;
            }

            return [2000 + (int) $parts[1], (int) $parts[2]];
        });
    }

    /** @return array<int, int> map tahun => nomor urut maksimal */
    private function maksNomorUmum(string $tabel, string $kolom): array
    {
        return $this->parseKolom($tabel, $kolom, function (string $nilai): ?array {
            $parts = explode('/', $nilai);
            if (count($parts) < 3) {
                return null;
            }

            return [(int) $parts[1], (int) $parts[2]];
        });
    }

    /** @return array<int, int> map tahun => nomor urut maksimal */
    private function maksBilling(): array
    {
        return $this->parseKolom('billings', 'kode_billing', function (string $nilai): ?array {
            if (strlen($nilai) !== 15) {
                return null;
            }

            return [2000 + (int) substr($nilai, 1, 2), (int) substr($nilai, 7)];
        });
    }

    /**
     * Baca satu kolom nomor dan kumpulkan nomor urut tertinggi per tahun.
     *
     * @param  callable(string): (array{0:int,1:int}|null)  $parser
     * @return array<int, int>
     */
    private function parseKolom(string $tabel, string $kolom, callable $parser): array
    {
        $hasil = [];

        DB::table($tabel)
            ->whereNotNull($kolom)
            ->orderBy('id')
            ->pluck($kolom)
            ->each(function ($nilai) use (&$hasil, $parser) {
                $parsed = $parser((string) $nilai);
                if ($parsed === null) {
                    return;
                }

                [$tahun, $seq] = $parsed;
                $hasil[$tahun] = max($hasil[$tahun] ?? 0, $seq);
            });

        return $hasil;
    }
}
