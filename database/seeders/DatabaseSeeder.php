<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Master & RBAC
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
            WilayahSeeder::class,
            JenisPajakSeeder::class,
            TarifPajakSeeder::class,
            AturanJatuhTempoSeeder::class,
            AturanDendaSeeder::class,
            AturanPerhitunganPajakSeeder::class,
            AtributObjekPajakSeeder::class,
            TargetPajakSeeder::class,
            MetodePembayaranSeeder::class,

            // Master wajib pajak & objek pajak
            WajibPajakSeeder::class,
            ObjekPajakSeeder::class,
            PeriodePajakSeeder::class,

            // Transaksi: pendataan, SPTPD, pemeriksaan
            PendataanObjekSeeder::class,
            SptpdSeeder::class,
            PemeriksaanSptpdSeeder::class,

            // Transaksi: ketetapan, STPD, billing, pembayaran
            KetetapanPajakSeeder::class,
            StpdSeeder::class,
            BillingSeeder::class,
            PembayaranSeeder::class,
            RiwayatDendaSeeder::class,

            // Transaksi: pembatalan, pengingat, rekonsiliasi
            PengajuanPembatalanSeeder::class,
            PengingatPelaporanSeeder::class,
            RekonsiliasiKasSeeder::class,

            // Lampiran & jejak audit
            LampiranSeeder::class,
            AuditLogSeeder::class,

            // Wajib terakhir: selaraskan counter dengan seluruh dokumen di atas
            NomorDokumenSeeder::class,
        ]);
    }
}
