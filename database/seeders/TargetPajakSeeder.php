<?php

namespace Database\Seeders;

use App\Models\JenisPajak;
use App\Models\TargetPajak;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TargetPajakSeeder extends Seeder
{
    public function run(): void
    {
        $admin = DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');

        // Target tahunan tahun berjalan untuk semua jenis pajak — demo.
        $tahun = (int) now()->year;
        $targetDefault = 500_000_000; // Rp 500 juta / tahun / jenis pajak

        foreach (JenisPajak::orderBy('kode_pajak')->get() as $jp) {
            $exists = TargetPajak::where('jenis_pajak_id', $jp->id)
                ->where('kode_periode', (string) $tahun)
                ->exists();
            if ($exists) {
                continue;
            }

            TargetPajak::create([
                'jenis_pajak_id' => $jp->id,
                'kode_periode' => (string) $tahun,
                'target' => $targetDefault,
                'dibuat_oleh' => $admin,
            ]);
        }
    }
}
