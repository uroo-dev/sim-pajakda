<?php

namespace Database\Seeders;

use App\Models\AturanPerhitunganPajak;
use App\Models\JenisPajak;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AturanPerhitunganPajakSeeder extends Seeder
{
    public function run(): void
    {
        $admin = DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');

        $konfigurasiPerJenis = [
            'PBJT-MAKMIN' => ['dasar_pengenaan' => 'omzet', 'komponen' => ['persentase', 'dasar_pengenaan']],
            'PBJT-HOTEL' => ['dasar_pengenaan' => 'omzet_kamar', 'komponen' => ['persentase', 'dasar_pengenaan']],
            'PBJT-HIBURAN' => ['dasar_pengenaan' => 'penjualan_tiket', 'komponen' => ['persentase', 'dasar_pengenaan']],
            'PBJT-PARKIR' => ['dasar_pengenaan' => 'pendapatan_parkir', 'komponen' => ['persentase', 'dasar_pengenaan']],
            'PBJT-LISTRIK' => ['dasar_pengenaan' => 'nilai_jual_listrik', 'komponen' => ['persentase', 'dasar_pengenaan']],
            'REKLAME' => ['dasar_pengenaan' => 'nilai_sewa_reklame', 'komponen' => ['jenis_reklame', 'ukuran', 'lokasi', 'jumlah_muka', 'durasi', 'persentase']],
            'AIR-TANAH' => ['dasar_pengenaan' => 'nilai_perolehan_air', 'komponen' => ['volume', 'sumber', 'peruntukan', 'persentase']],
            'MBLB' => ['dasar_pengenaan' => 'nilai_jual_galian', 'komponen' => ['volume', 'jenis_bahan', 'persentase']],
            'WALET' => ['dasar_pengenaan' => 'nilai_jual_sarang', 'komponen' => ['volume', 'persentase']],
        ];

        foreach (JenisPajak::orderBy('kode_pajak')->get() as $jenisPajak) {
            $konfigurasi = $konfigurasiPerJenis[$jenisPajak->kode_pajak]
                ?? ['dasar_pengenaan' => 'dasar_pengenaan', 'komponen' => ['persentase']];

            AturanPerhitunganPajak::firstOrCreate(
                [
                    'jenis_pajak_id' => $jenisPajak->id,
                    'kode_aturan' => 'TARIF_UMUM',
                    'versi' => 1,
                ],
                [
                    'nama_aturan' => 'Perhitungan '.$jenisPajak->nama_pajak,
                    'konfigurasi_rumus' => [
                        'metode' => 'persentase',
                        'dasar_pengenaan' => $konfigurasi['dasar_pengenaan'],
                        'komponen' => $konfigurasi['komponen'],
                        'sumber_tarif' => 'tarif_pajaks',
                        'pembulatan' => 2,
                    ],
                    'tanggal_mulai' => '2024-01-01',
                    'tanggal_akhir' => null,
                    'status' => true,
                    'dibuat_oleh' => $admin,
                ]
            );
        }
    }
}
