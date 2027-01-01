<?php

namespace Database\Seeders;

use App\Models\Pembayaran;
use App\Models\RekonsiliasiKas;
use App\Models\RekonsiliasiKasDetail;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Data contoh rekonsiliasi kas harian (shift 1) untuk setiap tanggal
 * yang memiliki pembayaran berhasil. Seluruh detail masuk ke satu shift
 * dan totalnya dihitung ulang dari detail agar selalu konsisten.
 */
class RekonsiliasiKasSeeder extends Seeder
{
    public function run(): void
    {
        $pembayarans = Pembayaran::with('metodePembayaran')
            ->where('status', 'BERHASIL')
            ->orderBy('id')
            ->get();

        if ($pembayarans->isEmpty()) {
            return;
        }

        // Kelompokkan per kasir + tanggal pembayaran.
        $kelompok = $pembayarans->groupBy(
            fn (Pembayaran $pembayaran) => $pembayaran->kasir_id.'|'.$pembayaran->tanggal_bayar->toDateString()
        );

        foreach ($kelompok as $items) {
            $this->pastikanRekonsiliasi($items);
        }
    }

    /** Buat rekonsiliasi + detail untuk sekumpulan pembayaran satu shift. */
    private function pastikanRekonsiliasi(Collection $items): void
    {
        /** @var Pembayaran $first */
        $first = $items->first();
        $tanggal = $first->tanggal_bayar->copy()->startOfDay();
        $nomorShift = 1;

        $rekonsiliasi = RekonsiliasiKas::where('kasir_id', $first->kasir_id)
            ->whereDate('tanggal', $tanggal->toDateString())
            ->where('nomor_shift', $nomorShift)
            ->first();

        if (! $rekonsiliasi) {
            $tutup = $items->max(fn (Pembayaran $p) => $p->tanggal_bayar->getTimestamp());
            $tanggalTutup = Carbon::createFromTimestamp($tutup)->setTime(21, 0);

            $rekonsiliasi = RekonsiliasiKas::create([
                'kasir_id' => $first->kasir_id,
                'tanggal' => $tanggal->toDateString(),
                'nomor_shift' => $nomorShift,
                'status' => 'DITUTUP',
                'tanggal_buka' => $tanggal->copy()->setTime(8, 0),
                'tanggal_tutup' => $tanggalTutup,
                'catatan' => 'Rekonsiliasi shift pagi.',
            ]);
        }

        $totalTunai = 0.0;
        $totalNontunai = 0.0;

        foreach ($items as $pembayaran) {
            $nominal = round((float) $pembayaran->jumlah_bayar, 2);
            $kodeMetode = $pembayaran->metodePembayaran?->kode_metode;

            $detail = RekonsiliasiKasDetail::where('pembayaran_id', $pembayaran->id)->first();

            if (! $detail) {
                $detail = RekonsiliasiKasDetail::create([
                    'rekonsiliasi_id' => $rekonsiliasi->id,
                    'pembayaran_id' => $pembayaran->id,
                    'metode_pembayaran_id' => $pembayaran->metode_pembayaran_id,
                    'jumlah_sistem' => $nominal,
                    'jumlah_aktual' => $nominal,
                    'selisih' => 0,
                ]);
            }

            if ($kodeMetode === 'TUNAI') {
                $totalTunai += (float) $detail->jumlah_sistem;
            } else {
                $totalNontunai += (float) $detail->jumlah_sistem;
            }
        }

        $rekonsiliasi->update([
            'total_tunai_sistem' => round($totalTunai, 2),
            'total_tunai_aktual' => round($totalTunai, 2),
            'total_nontunai_sistem' => round($totalNontunai, 2),
            'total_nontunai_aktual' => round($totalNontunai, 2),
            'total_selisih' => 0,
        ]);
    }
}
