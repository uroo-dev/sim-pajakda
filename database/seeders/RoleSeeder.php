<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'kode_role' => 'ADMIN',
                'nama_role' => 'Administrator',
                'deskripsi' => 'Mengelola seluruh sistem.',
            ],
            [
                'kode_role' => 'PETUGAS_PENDAFTARAN',
                'nama_role' => 'Petugas Pendaftaran',
                'deskripsi' => 'Mengelola pendaftaran wajib pajak.',
            ],
            [
                'kode_role' => 'WAJIB_PAJAK',
                'nama_role' => 'Wajib Pajak',
                'deskripsi' => 'Mengelola data dan kewajiban pajak sendiri.',
            ],
            [
                'kode_role' => 'PETUGAS_PENDATAAN',
                'nama_role' => 'Petugas Pendataan',
                'deskripsi' => 'Melakukan pendataan objek pajak.',
            ],
            [
                'kode_role' => 'VERIFIKATOR_PENETAP',
                'nama_role' => 'Verifikator dan Penetap',
                'deskripsi' => 'Memverifikasi dan menetapkan pajak.',
            ],
            [
                'kode_role' => 'KASIR_BENDAHARA',
                'nama_role' => 'Kasir dan Bendahara',
                'deskripsi' => 'Mengelola transaksi pembayaran.',
            ],
            [
                'kode_role' => 'PIMPINAN',
                'nama_role' => 'Pimpinan',
                'deskripsi' => 'Memantau laporan dan kinerja sistem.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['kode_role' => $role['kode_role']],
                $role
            );
        }
    }
}
