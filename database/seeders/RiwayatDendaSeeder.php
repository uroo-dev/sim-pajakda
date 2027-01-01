<?php

namespace Database\Seeders;

use App\Models\AturanDenda;
use App\Models\Billing;
use App\Models\ObjekPajak;
use App\Models\RiwayatDenda;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Riwayat perhitungan denda untuk billing yang memiliki denda
 * (selaras dengan billing.jumlah_denda dan aturan denda aktif).
 */
class RiwayatDendaSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Billing::where('jumlah_denda', '>', 0)->orderBy('id')->get() as $billing) {
            if (RiwayatDenda::where('billing_id', $billing->id)->exists()) {
                continue;
            }

            $jenisPajakId = ObjekPajak::find($billing->objek_pajak_id)?->jenis_pajak_id;
            $aturan = AturanDenda::where('jenis_pajak_id', $jenisPajakId)
                ->orderBy('tanggal_mulai')
                ->first();

            if (! $aturan) {
                continue;
            }

            $pokok = (float) $billing->jumlah_pokok;
            $denda = (float) $billing->jumlah_denda;
            $persentasePerBulan = (float) $aturan->persentase_per_bulan;

            $bulan = $pokok > 0 && $persentasePerBulan > 0
                ? max(1, (int) round($denda / ($pokok * $persentasePerBulan / 100)))
                : 1;

            RiwayatDenda::create([
                'billing_id' => $billing->id,
                'aturan_denda_id' => $aturan->id,
                'bulan_keterlambatan' => $bulan,
                'dasar_perhitungan' => $pokok,
                'persentase_snapshot' => round($bulan * $persentasePerBulan, 4),
                'nominal_denda' => $denda,
                'tanggal_perhitungan' => Carbon::parse($billing->tanggal_jatuh_tempo)
                    ->addDays($bulan * 30 - 15)
                    ->setTime(10, 0),
            ]);
        }
    }
}
