<?php

namespace Database\Seeders;

use App\Models\JenisPajak;
use App\Models\TarifPajak;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TarifPajakSeeder extends Seeder
{
    public function run(): void
    {
        // Tarif awal 10% mulai 1 Jan 2024 tanpa batas akhir, untuk demo.
        $seed = [
            ['kode' => 'PBJT-MAKMIN',  'jenis_tarif' => 'PERSENTASE', 'tarif' => 10, 'keterangan' => 'Tarif contoh 10% (PRD)'],
            ['kode' => 'PBJT-HOTEL',   'jenis_tarif' => 'PERSENTASE', 'tarif' => 10, 'keterangan' => 'Tarif contoh 10%'],
            ['kode' => 'PBJT-HIBURAN', 'jenis_tarif' => 'PERSENTASE', 'tarif' => 10, 'keterangan' => 'Tarif contoh 10%'],
            ['kode' => 'PBJT-PARKIR',  'jenis_tarif' => 'PERSENTASE', 'tarif' => 10, 'keterangan' => 'Tarif contoh 10%'],
            ['kode' => 'PBJT-LISTRIK', 'jenis_tarif' => 'PERSENTASE', 'tarif' => 10, 'keterangan' => 'Tarif contoh 10%'],
            ['kode' => 'REKLAME',      'jenis_tarif' => 'PERSENTASE', 'tarif' => 25, 'keterangan' => 'Tarif contoh 25% dari NSR'],
            ['kode' => 'AIR-TANAH',    'jenis_tarif' => 'PERSENTASE', 'tarif' => 10, 'keterangan' => 'Tarif contoh 10%'],
            ['kode' => 'MBLB',         'jenis_tarif' => 'PERSENTASE', 'tarif' => 10, 'keterangan' => 'Tarif contoh 10%'],
            ['kode' => 'WALET',        'jenis_tarif' => 'PERSENTASE', 'tarif' => 10, 'keterangan' => 'Tarif contoh 10%'],
        ];

        foreach ($seed as $row) {
            $jenisPajak = JenisPajak::where('kode_pajak', $row['kode'])->first();
            if (! $jenisPajak) {
                $this->command?->warn("Jenis pajak {$row['kode']} belum ada. Jalankan JenisPajakSeeder dulu.");

                continue;
            }

            // Skip kalau sudah ada tarif aktif untuk jenis pajak ini
            $exists = TarifPajak::where('jenis_pajak_id', $jenisPajak->id)
                ->whereNull('tanggal_akhir')
                ->exists();
            if ($exists) {
                continue;
            }

            TarifPajak::create([
                'jenis_pajak_id' => $jenisPajak->id,
                'jenis_tarif' => $row['jenis_tarif'],
                'tarif' => $row['tarif'],
                'tanggal_mulai' => '2024-01-01',
                'tanggal_akhir' => null,
                'keterangan' => $row['keterangan'],
                'dibuat_oleh' => DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id')
                    ?? DB::table('users')->value('id'),
            ]);
        }
    }
}
