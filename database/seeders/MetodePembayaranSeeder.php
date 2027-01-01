<?php

namespace Database\Seeders;

use App\Models\MetodePembayaran;
use Illuminate\Database\Seeder;

class MetodePembayaranSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['kode_metode' => 'TUNAI',    'nama_metode' => 'Tunai'],
            ['kode_metode' => 'TRANSFER', 'nama_metode' => 'Transfer Bank'],
            ['kode_metode' => 'QRIS',     'nama_metode' => 'QRIS'],
            ['kode_metode' => 'DEBIT',    'nama_metode' => 'Kartu Debit'],
        ];

        foreach ($data as $row) {
            MetodePembayaran::updateOrCreate(
                ['kode_metode' => $row['kode_metode']],
                $row + ['status' => true]
            );
        }
    }
}
