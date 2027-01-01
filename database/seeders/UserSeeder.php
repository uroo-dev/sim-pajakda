<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            'SUPER_ADMIN' => ['email' => 'admin@sim-pajakda.test',     'name' => 'Super Admin',               'jabatan' => 'Administrator Sistem'],
            'PETUGAS_PENDAFTARAN' => ['email' => 'petugas@sim-pajakda.test',   'name' => 'Petugas Pendaftaran Demo',  'jabatan' => 'Petugas Pendaftaran'],
            'WAJIB_PAJAK' => ['email' => 'wp@sim-pajakda.test',        'name' => 'Wajib Pajak Demo',          'jabatan' => null],
        ];

        foreach ($users as $kodeRole => $data) {
            $roleId = DB::table('roles')->where('kode_role', $kodeRole)->value('id');

            if (! $roleId) {
                $this->command?->warn("Role {$kodeRole} belum ada. Jalankan RoleSeeder dulu.");

                continue;
            }

            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'role_id' => $roleId,
                    'name' => $data['name'],
                    'password' => 'password',   // auto-hash oleh cast 'hashed'
                    'no_hp' => '081234567890',
                    'jabatan' => $data['jabatan'] ?? null,
                    'status' => 'AKTIF',
                ]
            );
        }
    }
}
