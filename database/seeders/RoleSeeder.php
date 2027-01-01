<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'SUPER_ADMIN' => 'Admin / Super Admin',
            'PETUGAS_PENDAFTARAN' => 'Petugas Pendaftaran (Front Office)',
            'WAJIB_PAJAK' => 'Wajib Pajak',
        ];

        $now = now();

        foreach ($roles as $kode => $nama) {
            DB::table('roles')->updateOrInsert(
                ['kode_role' => $kode],
                [
                    'nama_role' => $nama,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
