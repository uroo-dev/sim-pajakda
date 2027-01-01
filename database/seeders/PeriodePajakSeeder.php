<?php

namespace Database\Seeders;

use App\Models\AturanJatuhTempo;
use App\Models\JenisPajak;
use App\Models\PeriodePajak;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

class PeriodePajakSeeder extends Seeder
{
    public function run(): void
    {
        // Periode tahun berjalan (dipakai API/test) dan tahun sebelumnya
        // (dipakai data transaksi historis hasil seeder).
        $tahunList = [(int) now()->year - 1, (int) now()->year];

        foreach (JenisPajak::orderBy('kode_pajak')->get() as $jenisPajak) {
            foreach ($tahunList as $tahun) {
                if ($jenisPajak->periode === 'BULANAN') {
                    for ($bulan = 1; $bulan <= 12; $bulan++) {
                        $mulai = Carbon::create($tahun, $bulan, 1)->startOfDay();
                        $akhir = $mulai->copy()->endOfMonth()->startOfDay();

                        $this->pastikanPeriode(
                            $jenisPajak,
                            sprintf('%04d-%02d', $tahun, $bulan),
                            $mulai,
                            $akhir,
                        );
                    }

                    continue;
                }

                // TAHUNAN dan INSIDENTAL (mis. Reklame) memakai satu periode per tahun.
                $mulai = Carbon::create($tahun, 1, 1)->startOfDay();
                $akhir = Carbon::create($tahun, 12, 31)->startOfDay();

                $this->pastikanPeriode($jenisPajak, sprintf('%04d', $tahun), $mulai, $akhir);
            }
        }
    }

    /** Buat periode bila belum ada (idempotent berdasarkan jenis pajak + kode periode). */
    private function pastikanPeriode(
        JenisPajak $jenisPajak,
        string $kodePeriode,
        Carbon $mulai,
        Carbon $akhir,
    ): PeriodePajak {
        $existing = PeriodePajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('kode_periode', $kodePeriode)
            ->first();

        if ($existing) {
            return $existing;
        }

        return PeriodePajak::create([
            'jenis_pajak_id' => $jenisPajak->id,
            'kode_periode' => $kodePeriode,
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_akhir' => $akhir->toDateString(),
            'tanggal_jatuh_tempo' => $this->hitungJatuhTempo($jenisPajak, $akhir)->toDateString(),
            'status' => 'OPEN',
        ]);
    }

    /** Hitung jatuh tempo mengikuti aturan aktif, sama seperti controller aplikasi. */
    private function hitungJatuhTempo(JenisPajak $jenisPajak, CarbonInterface $tanggalAkhir): Carbon
    {
        $acuan = now();

        $aturan = AturanJatuhTempo::query()
            ->where('jenis_pajak_id', $jenisPajak->id)
            ->whereDate('tanggal_mulai', '<=', $acuan->toDateString())
            ->where(function ($q) use ($acuan) {
                $q->whereNull('tanggal_akhir')->orWhereDate('tanggal_akhir', '>=', $acuan->toDateString());
            })
            ->orderByDesc('tanggal_mulai')
            ->first();

        $terbit = Carbon::parse($acuan);

        if (! $aturan) {
            return Carbon::parse($tanggalAkhir)->addDays(15);
        }

        return match ($aturan->tipe_aturan) {
            'HARI_SETELAH_PERIODE' => Carbon::parse($tanggalAkhir)
                ->addDays((int) ($aturan->jumlah_hari ?? 15)),
            'HARI_SETELAH_TERBIT' => $terbit->copy()
                ->addDays((int) ($aturan->jumlah_hari ?? 15)),
            'TANGGAL_TETAP' => $terbit->copy()
                ->addMonthsNoOverflow((int) ($aturan->pergeseran_bulan ?? 1))
                ->day(min((int) ($aturan->tanggal_jatuh_tempo ?? 15), $terbit->copy()->addMonthsNoOverflow((int) ($aturan->pergeseran_bulan ?? 1))->daysInMonth)),
            default => $terbit->copy()->addDays((int) ($aturan->jumlah_hari ?? 15)),
        };
    }
}
