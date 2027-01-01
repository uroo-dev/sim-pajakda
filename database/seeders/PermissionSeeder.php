<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Manajemen Sistem
            ['user.lihat',            'Lihat pengguna'],
            ['user.kelola',           'Tambah/ubah/nonaktifkan pengguna'],
            ['role.lihat',            'Lihat role & permission'],
            ['role.kelola',           'Atur role & permission'],
            ['master.kelola',         'Kelola master (wilayah, jenis pajak, tarif, denda, jatuh tempo, target, periode)'],
            ['audit.lihat',           'Lihat audit log'],

            // WP & OP
            ['wp.lihat',              'Lihat data WP'],
            ['wp.kelola',             'Daftar/ubah WP'],
            ['wp.verifikasi',         'Verifikasi WP → aktifkan, terbitkan NPWPD'],
            ['op.lihat',              'Lihat data OP'],
            ['op.kelola',             'Daftar/ubah OP'],
            ['op.verifikasi',         'Verifikasi OP → terbitkan NOPD'],

            // SPTPD (SELF)
            ['sptpd.lihat',           'Lihat SPTPD'],
            ['sptpd.lapor',           'Lapor SPTPD'],
            ['sptpd.betulkan',        'Buat SPTPD pembetulan'],
            ['sptpd.periksa',         'Periksa SPTPD (terbitkan SKPD kurang bayar / STPD)'],

            // Pendataan (OFFICIAL)
            ['pendataan.lihat',       'Lihat data pendataan'],
            ['pendataan.kelola',      'Input/ubah data pendataan objek'],
            ['pendataan.periksa',     'Periksa pendataan (antrean penetapan)'],

            // Ketetapan
            ['ketetapan.lihat',       'Lihat ketetapan'],
            ['ketetapan.tetapkan',    'Terbitkan SKPD'],
            ['ketetapan.koreksi',     'Koreksi/pembetulan ketetapan'],
            ['ketetapan.batalkan',    'Batalkan ketetapan (perlu persetujuan Pimpinan)'],
            ['stpd.terbitkan',        'Terbitkan STPD'],

            // Billing & Pembayaran
            ['billing.lihat',         'Lihat billing'],
            ['pembayaran.lihat',      'Lihat pembayaran'],
            ['pembayaran.input',      'Input pembayaran loket'],
            ['pembayaran.batalkan',   'Batalkan pembayaran (void berizin)'],
            ['rekonsiliasi.kelola',   'Kelola rekonsiliasi kas harian'],

            // Laporan & Dashboard
            ['dashboard.lihat',       'Lihat dashboard pimpinan'],
            ['laporan.lihat',         'Lihat laporan'],
            ['laporan.ekspor',        'Ekspor laporan (PDF/Excel)'],

            // Pengingat
            ['pengingat.kirim',       'Kirim pengingat WA ke WP'],
        ];

        $now = now();

        foreach ($permissions as [$kode, $nama]) {
            DB::table('permissions')->updateOrInsert(
                ['kode_permission' => $kode],
                [
                    'nama_permission' => $nama,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
