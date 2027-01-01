<?php

namespace Database\Seeders;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Database\Seeder;

class WilayahSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['kode' => 'KEC-001', 'nama' => 'Sukamaju', 'kelurahans' => [
                ['kode' => 'KEL-001', 'nama' => 'Sukamaju Barat'],
                ['kode' => 'KEL-002', 'nama' => 'Sukamaju Timur'],
            ]],
            ['kode' => 'KEC-002', 'nama' => 'Cendana', 'kelurahans' => [
                ['kode' => 'KEL-003', 'nama' => 'Cendana Utara'],
                ['kode' => 'KEL-004', 'nama' => 'Cendana Selatan'],
            ]],
            ['kode' => 'KEC-003', 'nama' => 'Mekarjaya', 'kelurahans' => [
                ['kode' => 'KEL-005', 'nama' => 'Mekarjaya Indah'],
                ['kode' => 'KEL-006', 'nama' => 'Mekarjaya Permai'],
            ]],
        ];

        foreach ($data as $kec) {
            $kecamatan = Kecamatan::updateOrCreate(
                ['kode_kecamatan' => $kec['kode']],
                ['nama_kecamatan' => $kec['nama']]
            );

            foreach ($kec['kelurahans'] as $kel) {
                Kelurahan::updateOrCreate(
                    ['kode_kelurahan' => $kel['kode']],
                    [
                        'kecamatan_id' => $kecamatan->id,
                        'nama_kelurahan' => $kel['nama'],
                    ]
                );
            }
        }
    }
}
