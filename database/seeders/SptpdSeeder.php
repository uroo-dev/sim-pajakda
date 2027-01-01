<?php

namespace Database\Seeders;

use App\Models\AturanPerhitunganPajak;
use App\Models\JenisPajak;
use App\Models\ObjekPajak;
use App\Models\PeriodePajak;
use App\Models\Sptpd;
use App\Models\TarifPajak;
use Carbon\Carbon;
use Database\Seeders\Concerns\HasNomorDokumen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh SPTPD (SELF assessment) tahun sebelumnya untuk seluruh
 * objek pajak SELF: NORMAL, NIHIL, dan satu PEMBETULAN.
 */
class SptpdSeeder extends Seeder
{
    use HasNomorDokumen;

    public function run(): void
    {
        $tahun = (int) now()->year - 1;
        $pelapor = DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');

        // 1. PBJT Makanan & Minuman bulan 1-5.
        for ($bulan = 1; $bulan <= 5; $bulan++) {
            $this->pastikanSptpd('PBJT-MAKMIN', $bulan, 1_000_000, $tahun, $pelapor);
        }

        // 2. PBJT Hotel bulan 1-2.
        $this->pastikanSptpd('PBJT-HOTEL', 1, 2_000_000, $tahun, $pelapor);
        $this->pastikanSptpd('PBJT-HOTEL', 2, 2_000_000, $tahun, $pelapor);

        // 3. PBJT Hiburan: bulan 1 normal, bulan 2 normal lalu dibetulkan.
        $this->pastikanSptpd('PBJT-HIBURAN', 1, 1_000_000, $tahun, $pelapor);
        $asli = $this->pastikanSptpd('PBJT-HIBURAN', 2, 1_000_000, $tahun, $pelapor);
        $this->pastikanSptpd('PBJT-HIBURAN', 2, 1_500_000, $tahun, $pelapor, 'PEMBETULAN', $asli);

        // 4. PBJT Parkir bulan 1-2, Listrik bulan 1.
        $this->pastikanSptpd('PBJT-PARKIR', 1, 1_000_000, $tahun, $pelapor);
        $this->pastikanSptpd('PBJT-PARKIR', 2, 1_000_000, $tahun, $pelapor);
        $this->pastikanSptpd('PBJT-LISTRIK', 1, 1_000_000, $tahun, $pelapor);

        // 5. MBLB dan Walet (Walet bulan 2 dibuat NIHIL).
        $this->pastikanSptpd('MBLB', 1, 1_000_000, $tahun, $pelapor);
        $this->pastikanSptpd('WALET', 1, 1_000_000, $tahun, $pelapor);
        $this->pastikanSptpd('WALET', 2, 0, $tahun, $pelapor, 'NIHIL');
    }

    /** Buat satu SPTPD bila belum ada (idempotent berdasarkan OP + periode + revisi). */
    private function pastikanSptpd(
        string $kodePajak,
        int $bulan,
        float $dasarInput,
        int $tahun,
        ?int $pelaporId,
        string $jenisLaporan = 'NORMAL',
        ?Sptpd $sptpdSebelumnya = null,
    ): Sptpd {
        $jenisPajak = JenisPajak::where('kode_pajak', $kodePajak)->firstOrFail();

        $objekPajak = ObjekPajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('status', 'AKTIF')
            ->orderBy('id')
            ->firstOrFail();

        $periode = PeriodePajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('kode_periode', sprintf('%04d-%02d', $tahun, $bulan))
            ->firstOrFail();

        $nomorRevisi = $jenisLaporan === 'PEMBETULAN'
            ? ((int) ($sptpdSebelumnya?->nomor_revisi ?? 1)) + 1
            : 1;

        $existing = Sptpd::where('objek_pajak_id', $objekPajak->id)
            ->where('periode_pajak_id', $periode->id)
            ->where('nomor_revisi', $nomorRevisi)
            ->first();

        if ($existing) {
            return $existing;
        }

        $tarif = TarifPajak::where('jenis_pajak_id', $jenisPajak->id)
            ->orderByDesc('tanggal_mulai')
            ->firstOrFail();

        $aturanId = AturanPerhitunganPajak::where('jenis_pajak_id', $jenisPajak->id)
            ->orderBy('versi')
            ->value('id');

        $dasar = $jenisLaporan === 'NIHIL' ? 0.0 : $dasarInput;
        $pajak = $this->hitungPajak($dasar, $tarif);

        $tanggalAkhir = Carbon::parse($periode->tanggal_akhir);
        $tanggalLapor = $tanggalAkhir->copy()->addDays(3)->setTime(9, 0);

        return Sptpd::create([
            'wajib_pajak_id' => $objekPajak->wajib_pajak_id,
            'objek_pajak_id' => $objekPajak->id,
            'jenis_pajak_id' => $jenisPajak->id,
            'periode_pajak_id' => $periode->id,
            'aturan_perhitungan_id' => $aturanId,
            'nomor_sptpd' => $this->nomorDokumen('SPTPD', $tahun),
            'jenis_laporan' => $jenisLaporan,
            'sptpd_sebelumnya_id' => $sptpdSebelumnya?->id,
            'nomor_revisi' => $nomorRevisi,
            'dasar_pengenaan' => $dasar,
            'jenis_tarif_snapshot' => $tarif->jenis_tarif,
            'tarif_snapshot' => (float) $tarif->tarif,
            'pajak_terutang' => $pajak,
            'perhitungan_snapshot' => [
                'dasar' => $dasar,
                'jenis_tarif' => $tarif->jenis_tarif,
                'tarif' => (float) $tarif->tarif,
                'pajak' => $pajak,
                'tanggal_hitung' => $tanggalLapor->toDateTimeString(),
            ],
            'tanggal_jatuh_tempo' => $periode->tanggal_jatuh_tempo->toDateString(),
            'dilaporkan_oleh' => $pelaporId,
            'dilaporkan_via' => 'PETUGAS',
            'tanggal_lapor' => $tanggalLapor,
            'status' => 'DILAPORKAN',
        ]);
    }

    /** Hitung pajak sesuai jenis tarif. */
    private function hitungPajak(float $dasar, TarifPajak $tarif): float
    {
        return match ($tarif->jenis_tarif) {
            'PERSENTASE' => round($dasar * ((float) $tarif->tarif) / 100, 2),
            'NOMINAL' => round((float) $tarif->tarif, 2),
            'PER_UNIT' => round($dasar * ((float) $tarif->tarif), 2),
            default => 0.0,
        };
    }
}
