<?php

namespace Database\Seeders;

use App\Models\AturanJatuhTempo;
use App\Models\JenisPajak;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AturanJatuhTempoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');

        foreach (JenisPajak::orderBy('kode_pajak')->get() as $jp) {
            $exists = AturanJatuhTempo::where('jenis_pajak_id', $jp->id)->exists();
            if ($exists) {
                continue;
            }

            // Default: HARI_SETELAH_PERIODE 15 hari untuk semua
            // Khusus REKLAME (insidental): HARI_SETELAH_TERBIT 30 hari
            if ($jp->kode_pajak === 'REKLAME') {
                $tipe = 'HARI_SETELAH_TERBIT';
                $jumlah = 30;
            } elseif ($jp->periode === 'TAHUNAN') {
                $tipe = 'TANGGAL_TETAP';
                $jumlah = null;
            } else {
                $tipe = 'HARI_SETELAH_PERIODE';
                $jumlah = 15;
            }

            AturanJatuhTempo::create([
                'jenis_pajak_id' => $jp->id,
                'tipe_aturan' => $tipe,
                'jumlah_hari' => $jumlah,
                'tanggal_jatuh_tempo' => $tipe === 'TANGGAL_TETAP' ? 15 : null,
                'pergeseran_bulan' => $tipe === 'TANGGAL_TETAP' ? 1 : null,
                'tanggal_mulai' => '2024-01-01',
                'tanggal_akhir' => null,
                'dibuat_oleh' => $admin,
            ]);
        }
    }
}
