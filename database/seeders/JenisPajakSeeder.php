<?php

namespace Database\Seeders;

use App\Models\JenisPajak;
use Illuminate\Database\Seeder;

class JenisPajakSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'kode_pajak' => 'PBJT-MAKMIN',
                'nama_pajak' => 'PBJT Makanan dan/atau Minuman (Restoran/Rumah Makan)',
                'metode_penetapan' => 'SELF',
                'dasar_pengenaan' => 'Omzet/jumlah yang dibayarkan konsumen',
                'periode' => 'BULANAN',
            ],
            [
                'kode_pajak' => 'PBJT-HOTEL',
                'nama_pajak' => 'PBJT Jasa Perhotelan',
                'metode_penetapan' => 'SELF',
                'dasar_pengenaan' => 'Omzet kamar/jasa yang dibayarkan',
                'periode' => 'BULANAN',
            ],
            [
                'kode_pajak' => 'PBJT-HIBURAN',
                'nama_pajak' => 'PBJT Jasa Kesenian dan Hiburan',
                'metode_penetapan' => 'SELF',
                'dasar_pengenaan' => 'Jumlah yang dibayarkan (tiket/jasa)',
                'periode' => 'BULANAN',
            ],
            [
                'kode_pajak' => 'PBJT-PARKIR',
                'nama_pajak' => 'PBJT Jasa Parkir',
                'metode_penetapan' => 'SELF',
                'dasar_pengenaan' => 'Jumlah yang dibayarkan (pendapatan parkir)',
                'periode' => 'BULANAN',
            ],
            [
                'kode_pajak' => 'PBJT-LISTRIK',
                'nama_pajak' => 'PBJT Tenaga Listrik',
                'metode_penetapan' => 'SELF',
                'dasar_pengenaan' => 'Nilai jual tenaga listrik (listrik non-PLN/swakelola)',
                'periode' => 'BULANAN',
            ],
            [
                'kode_pajak' => 'REKLAME',
                'nama_pajak' => 'Pajak Reklame',
                'metode_penetapan' => 'OFFICIAL',
                'dasar_pengenaan' => 'Nilai Sewa Reklame (jenis, ukuran, lokasi, jumlah, durasi)',
                'periode' => 'INSIDENTAL',
            ],
            [
                'kode_pajak' => 'AIR-TANAH',
                'nama_pajak' => 'Pajak Air Tanah',
                'metode_penetapan' => 'OFFICIAL',
                'dasar_pengenaan' => 'Nilai Perolehan Air Tanah (volume, sumber, peruntukan)',
                'periode' => 'BULANAN',
            ],
            [
                'kode_pajak' => 'MBLB',
                'nama_pajak' => 'Pajak Mineral Bukan Logam dan Batuan (MBLB)',
                'metode_penetapan' => 'SELF',
                'dasar_pengenaan' => 'Nilai jual hasil pengambilan',
                'periode' => 'BULANAN',
            ],
            [
                'kode_pajak' => 'WALET',
                'nama_pajak' => 'Pajak Sarang Burung Walet',
                'metode_penetapan' => 'SELF',
                'dasar_pengenaan' => 'Nilai jual sarang burung walet',
                'periode' => 'BULANAN',
            ],
        ];

        foreach ($data as $row) {
            JenisPajak::updateOrCreate(
                ['kode_pajak' => $row['kode_pajak']],
                $row + ['status' => true]
            );
        }
    }
}
