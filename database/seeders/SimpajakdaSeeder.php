<?php

namespace Database\Seeders;

use App\Models\JenisPajak;
use App\Models\MetodePembayaran;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SimpajakdaSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $roles = [
                ['kode_role' => 'ADMIN', 'nama_role' => 'Admin / Super Admin'],
                ['kode_role' => 'PETUGAS_PENDAFTARAN', 'nama_role' => 'Petugas Pendaftaran'],
                ['kode_role' => 'WAJIB_PAJAK', 'nama_role' => 'Wajib Pajak'],
                ['kode_role' => 'PETUGAS_PENDATAAN', 'nama_role' => 'Petugas Pendataan'],
                ['kode_role' => 'VERIFIKATOR_PENETAP', 'nama_role' => 'Verifikator / Penetap'],
                ['kode_role' => 'KASIR_BENDAHARA', 'nama_role' => 'Kasir / Bendahara'],
                ['kode_role' => 'PIMPINAN', 'nama_role' => 'Pimpinan'],
            ];

            foreach ($roles as $role) {
                Role::updateOrCreate(['kode_role' => $role['kode_role']], $role);
            }

            $permissions = [
                'users.view' => 'Melihat pengguna', 'users.create' => 'Membuat pengguna',
                'users.update' => 'Mengubah pengguna', 'users.manage_roles' => 'Mengelola role',
                'taxpayers.view' => 'Melihat wajib pajak', 'taxpayers.create' => 'Mendaftarkan wajib pajak',
                'taxpayers.verify' => 'Memverifikasi wajib pajak', 'tax_objects.view' => 'Melihat objek pajak',
                'tax_objects.create' => 'Membuat objek pajak', 'tax_objects.verify' => 'Memverifikasi objek pajak',
                'tax_returns.create' => 'Membuat SPTPD', 'tax_returns.view' => 'Melihat SPTPD',
                'field_assessments.create' => 'Melakukan pendataan', 'field_assessments.review' => 'Memeriksa pendataan',
                'determinations.issue' => 'Menerbitkan ketetapan', 'stpds.issue' => 'Menerbitkan STPD',
                'billings.view' => 'Melihat billing', 'payments.create' => 'Mencatat pembayaran',
                'payments.cancel_request' => 'Mengajukan pembatalan', 'cancellations.approve' => 'Menyetujui pembatalan',
                'cash_closings.manage' => 'Mengelola tutup kas', 'reports.view' => 'Melihat laporan',
                'reports.export' => 'Mengekspor laporan', 'master.manage' => 'Mengelola master data',
                'audit.view' => 'Melihat audit log', 'reminders.send' => 'Mengirim pengingat',
            ];

            foreach ($permissions as $code => $name) {
                Permission::updateOrCreate(
                    ['kode_permission' => $code],
                    ['nama_permission' => $name]
                );
            }

            $permissionIds = Permission::query()->pluck('id', 'kode_permission');
            $rolePermissions = [
                'ADMIN' => array_keys($permissions),
                'PETUGAS_PENDAFTARAN' => ['taxpayers.view', 'taxpayers.create', 'taxpayers.verify', 'tax_objects.view', 'tax_objects.create', 'tax_objects.verify', 'tax_returns.create', 'tax_returns.view'],
                'WAJIB_PAJAK' => ['taxpayers.view', 'taxpayers.create', 'tax_objects.view', 'tax_returns.create', 'tax_returns.view', 'billings.view'],
                'PETUGAS_PENDATAAN' => ['tax_objects.view', 'field_assessments.create'],
                'VERIFIKATOR_PENETAP' => ['tax_returns.view', 'field_assessments.review', 'determinations.issue', 'stpds.issue'],
                'KASIR_BENDAHARA' => ['billings.view', 'payments.create', 'payments.cancel_request', 'cash_closings.manage'],
                'PIMPINAN' => ['cancellations.approve', 'reports.view', 'reports.export', 'audit.view'],
            ];

            foreach ($rolePermissions as $roleCode => $codes) {
                $role = Role::where('kode_role', $roleCode)->firstOrFail();
                $role->permissions()->sync(collect($codes)->map(fn (string $code) => $permissionIds[$code])->all());
            }

            $taxTypes = [
                ['kode_pajak' => 'PBJT_MAKANAN', 'nama_pajak' => 'PBJT Makanan dan/atau Minuman', 'metode_penetapan' => 'SELF', 'periode' => 'BULANAN'],
                ['kode_pajak' => 'PBJT_HOTEL', 'nama_pajak' => 'PBJT Jasa Perhotelan', 'metode_penetapan' => 'SELF', 'periode' => 'BULANAN'],
                ['kode_pajak' => 'PBJT_HIBURAN', 'nama_pajak' => 'PBJT Jasa Kesenian dan Hiburan', 'metode_penetapan' => 'SELF', 'periode' => 'BULANAN'],
                ['kode_pajak' => 'PBJT_PARKIR', 'nama_pajak' => 'PBJT Jasa Parkir', 'metode_penetapan' => 'SELF', 'periode' => 'BULANAN'],
                ['kode_pajak' => 'PBJT_LISTRIK', 'nama_pajak' => 'PBJT Tenaga Listrik', 'metode_penetapan' => 'SELF', 'periode' => 'BULANAN'],
                ['kode_pajak' => 'PAJAK_REKLAME', 'nama_pajak' => 'Pajak Reklame', 'metode_penetapan' => 'OFFICIAL', 'periode' => 'INSIDENTAL'],
                ['kode_pajak' => 'PAJAK_AIR_TANAH', 'nama_pajak' => 'Pajak Air Tanah', 'metode_penetapan' => 'OFFICIAL', 'periode' => 'BULANAN'],
                ['kode_pajak' => 'PAJAK_MBLB', 'nama_pajak' => 'Pajak Mineral Bukan Logam dan Batuan', 'metode_penetapan' => 'SELF', 'periode' => 'BULANAN'],
                ['kode_pajak' => 'PAJAK_WALET', 'nama_pajak' => 'Pajak Sarang Burung Walet', 'metode_penetapan' => 'SELF', 'periode' => 'BULANAN'],
            ];

            foreach ($taxTypes as $taxType) {
                JenisPajak::updateOrCreate(
                    ['kode_pajak' => $taxType['kode_pajak']],
                    $taxType + ['dasar_pengenaan' => null, 'status' => true]
                );
            }

            foreach ([
                ['kode_metode' => 'TUNAI', 'nama_metode' => 'Tunai'],
                ['kode_metode' => 'TRANSFER', 'nama_metode' => 'Transfer'],
                ['kode_metode' => 'QRIS', 'nama_metode' => 'QRIS'],
                ['kode_metode' => 'DEBIT', 'nama_metode' => 'Debit'],
            ] as $method) {
                MetodePembayaran::updateOrCreate(
                    ['kode_metode' => $method['kode_metode']],
                    $method + ['status' => true]
                );
            }
        });
    }
}
