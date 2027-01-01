<?php

namespace Database\Seeders;

use App\Models\AtributObjekPajak;
use App\Models\JenisPajak;
use Illuminate\Database\Seeder;

class AtributObjekPajakSeeder extends Seeder
{
    public function run(): void
    {
        // Daftar atribut objek pajak per jenis pajak (selaras dengan atribut_tambahan contoh).
        $atributPerJenis = [
            'PBJT-MAKMIN' => [
                ['kode_atribut' => 'nama_usaha', 'nama_atribut' => 'Nama Usaha', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => true],
                ['kode_atribut' => 'kapasitas_kursi', 'nama_atribut' => 'Kapasitas Kursi', 'tipe_data' => 'NUMBER', 'satuan' => 'kursi', 'wajib_diisi' => false],
                ['kode_atribut' => 'jenis_usaha', 'nama_atribut' => 'Jenis Usaha', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => false],
            ],
            'PBJT-HOTEL' => [
                ['kode_atribut' => 'nama_usaha', 'nama_atribut' => 'Nama Usaha', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => true],
                ['kode_atribut' => 'jumlah_kamar', 'nama_atribut' => 'Jumlah Kamar', 'tipe_data' => 'NUMBER', 'satuan' => 'kamar', 'wajib_diisi' => true],
                ['kode_atribut' => 'kelas_hotel', 'nama_atribut' => 'Kelas Hotel', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => false],
            ],
            'PBJT-HIBURAN' => [
                ['kode_atribut' => 'nama_usaha', 'nama_atribut' => 'Nama Usaha', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => true],
                ['kode_atribut' => 'kapasitas_kursi', 'nama_atribut' => 'Kapasitas Kursi', 'tipe_data' => 'NUMBER', 'satuan' => 'kursi', 'wajib_diisi' => false],
                ['kode_atribut' => 'jenis_hiburan', 'nama_atribut' => 'Jenis Hiburan', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => true],
            ],
            'PBJT-PARKIR' => [
                ['kode_atribut' => 'nama_usaha', 'nama_atribut' => 'Nama Usaha', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => true],
                ['kode_atribut' => 'kapasitas_kendaraan', 'nama_atribut' => 'Kapasitas Kendaraan', 'tipe_data' => 'NUMBER', 'satuan' => 'kendaraan', 'wajib_diisi' => true],
            ],
            'PBJT-LISTRIK' => [
                ['kode_atribut' => 'nama_usaha', 'nama_atribut' => 'Nama Usaha', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => true],
                ['kode_atribut' => 'kapasitas_daya', 'nama_atribut' => 'Kapasitas Daya', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => false],
            ],
            'REKLAME' => [
                ['kode_atribut' => 'jenis_reklame', 'nama_atribut' => 'Jenis Reklame', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => true],
                ['kode_atribut' => 'panjang', 'nama_atribut' => 'Panjang', 'tipe_data' => 'NUMBER', 'satuan' => 'meter', 'wajib_diisi' => true],
                ['kode_atribut' => 'lebar', 'nama_atribut' => 'Lebar', 'tipe_data' => 'NUMBER', 'satuan' => 'meter', 'wajib_diisi' => true],
                ['kode_atribut' => 'jumlah_muka', 'nama_atribut' => 'Jumlah Muka', 'tipe_data' => 'NUMBER', 'satuan' => 'muka', 'wajib_diisi' => true],
                ['kode_atribut' => 'lokasi', 'nama_atribut' => 'Lokasi Pemasangan', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => true],
                ['kode_atribut' => 'masa_pasang_bulan', 'nama_atribut' => 'Masa Pasang', 'tipe_data' => 'NUMBER', 'satuan' => 'bulan', 'wajib_diisi' => true],
            ],
            'AIR-TANAH' => [
                ['kode_atribut' => 'sumber', 'nama_atribut' => 'Sumber Air', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => true],
                ['kode_atribut' => 'debit_m3', 'nama_atribut' => 'Debit Pengambilan', 'tipe_data' => 'NUMBER', 'satuan' => 'm3/bulan', 'wajib_diisi' => true],
                ['kode_atribut' => 'peruntukan', 'nama_atribut' => 'Peruntukan', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => false],
            ],
            'MBLB' => [
                ['kode_atribut' => 'jenis_bahan', 'nama_atribut' => 'Jenis Bahan Galian', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => true],
                ['kode_atribut' => 'volume_m3', 'nama_atribut' => 'Volume Pengambilan', 'tipe_data' => 'NUMBER', 'satuan' => 'm3', 'wajib_diisi' => true],
                ['kode_atribut' => 'lokasi_galian', 'nama_atribut' => 'Lokasi Galian', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => false],
            ],
            'WALET' => [
                ['kode_atribut' => 'kapasitas_sarang', 'nama_atribut' => 'Kapasitas Sarang', 'tipe_data' => 'NUMBER', 'satuan' => 'sarang', 'wajib_diisi' => true],
                ['kode_atribut' => 'lokasi_bangunan', 'nama_atribut' => 'Lokasi Bangunan', 'tipe_data' => 'TEXT', 'satuan' => null, 'wajib_diisi' => true],
            ],
        ];

        foreach (JenisPajak::orderBy('kode_pajak')->get() as $jenisPajak) {
            $daftar = $atributPerJenis[$jenisPajak->kode_pajak] ?? [];

            foreach ($daftar as $urutan => $atribut) {
                AtributObjekPajak::updateOrCreate(
                    [
                        'jenis_pajak_id' => $jenisPajak->id,
                        'kode_atribut' => $atribut['kode_atribut'],
                    ],
                    [
                        'nama_atribut' => $atribut['nama_atribut'],
                        'tipe_data' => $atribut['tipe_data'],
                        'satuan' => $atribut['satuan'],
                        'wajib_diisi' => $atribut['wajib_diisi'],
                        'aturan_validasi' => null,
                        'urutan' => $urutan + 1,
                        'status' => true,
                    ]
                );
            }
        }
    }
}
