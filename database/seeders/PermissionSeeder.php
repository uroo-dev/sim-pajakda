<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Dashboard
            ['dashboard.view', 'Melihat dashboard', 'dashboard'],

            // Pengguna
            ['users.view', 'Melihat pengguna', 'users'],
            ['users.create', 'Menambah pengguna', 'users'],
            ['users.update', 'Mengubah pengguna', 'users'],
            ['users.delete', 'Menonaktifkan pengguna', 'users'],

            // Pendaftaran
            ['pendaftaran.view', 'Melihat pendaftaran', 'pendaftaran'],
            ['pendaftaran.create', 'Membuat pendaftaran', 'pendaftaran'],
            ['pendaftaran.update', 'Mengubah pendaftaran', 'pendaftaran'],
            ['pendaftaran.verify', 'Memverifikasi pendaftaran', 'pendaftaran'],

            // Pendataan
            ['pendataan.view', 'Melihat pendataan', 'pendataan'],
            ['pendataan.create', 'Membuat pendataan', 'pendataan'],
            ['pendataan.update', 'Mengubah pendataan', 'pendataan'],

            // Penetapan
            ['penetapan.view', 'Melihat penetapan', 'penetapan'],
            ['penetapan.create', 'Membuat penetapan', 'penetapan'],
            ['penetapan.verify', 'Memverifikasi penetapan', 'penetapan'],

            // Pembayaran
            ['pembayaran.view', 'Melihat pembayaran', 'pembayaran'],
            ['pembayaran.create', 'Mencatat pembayaran', 'pembayaran'],

            // Laporan
            ['laporan.view', 'Melihat laporan', 'laporan'],
            ['laporan.export', 'Mengekspor laporan', 'laporan'],

            // Pengaturan
            ['pengaturan.view', 'Melihat pengaturan', 'pengaturan'],
            ['pengaturan.manage', 'Mengelola pengaturan', 'pengaturan'],
        ];

        foreach ($permissions as [$kode, $nama, $modul]) {
            Permission::updateOrCreate(
                ['kode_permission' => $kode],
                [
                    'nama_permission' => $nama,
                    'modul' => $modul,
                ]
            );
        }
    }
}
