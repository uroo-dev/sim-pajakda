<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // '*' artinya semua permission di tabel permissions.
        $mapping = [
            'SUPER_ADMIN' => '*',

            'PETUGAS_PENDAFTARAN' => [
                'wp.lihat',
                'wp.kelola',
                'wp.verifikasi',
                'op.lihat',
                'op.kelola',
                'op.verifikasi',
            ],

            'WAJIB_PAJAK' => [
                'wp.lihat',
                'op.lihat',
                'sptpd.lihat',
                'sptpd.lapor',
                'sptpd.betulkan',
                'ketetapan.lihat',
                'billing.lihat',
                'pembayaran.lihat',
            ],
        ];

        $allPermissionIds = DB::table('permissions')->pluck('id')->all();

        DB::transaction(function () use ($mapping, $allPermissionIds) {
            DB::table('role_permissions')->delete();

            $now = now();

            foreach ($mapping as $kodeRole => $kodePermissions) {
                $roleId = DB::table('roles')->where('kode_role', $kodeRole)->value('id');

                if (! $roleId) {
                    $this->command?->warn("Role {$kodeRole} tidak ditemukan, dilewati.");

                    continue;
                }

                $permissionIds = $kodePermissions === '*'
                    ? $allPermissionIds
                    : DB::table('permissions')->whereIn('kode_permission', $kodePermissions)->pluck('id')->all();

                foreach ($permissionIds as $permissionId) {
                    DB::table('role_permissions')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                        'created_at' => $now,
                    ]);
                }
            }
        });
    }
}
