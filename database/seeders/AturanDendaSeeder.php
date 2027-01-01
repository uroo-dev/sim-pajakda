<?php

namespace Database\Seeders;

use App\Models\AturanDenda;
use App\Models\JenisPajak;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AturanDendaSeeder extends Seeder
{
    public function run(): void
    {
        $admin = DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');

        foreach (JenisPajak::orderBy('kode_pajak')->get() as $jp) {
            $exists = AturanDenda::where('jenis_pajak_id', $jp->id)->exists();
            if ($exists) {
                continue;
            }

            AturanDenda::create([
                'jenis_pajak_id' => $jp->id,
                'persentase_per_bulan' => 2,
                'batas_maksimal_persentase' => 24,
                'batas_maksimal_nominal' => null,
                'masa_tenggang_hari' => 0,
                'tanggal_mulai' => '2024-01-01',
                'tanggal_akhir' => null,
                'dibuat_oleh' => $admin,
            ]);
        }
    }
}
