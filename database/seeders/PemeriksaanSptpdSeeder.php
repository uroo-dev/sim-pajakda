<?php

namespace Database\Seeders;

use App\Models\JenisPajak;
use App\Models\ObjekPajak;
use App\Models\PemeriksaanSptpd;
use App\Models\PeriodePajak;
use App\Models\Sptpd;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh hasil pemeriksaan SPTPD oleh verifikator.
 */
class PemeriksaanSptpdSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = (int) now()->year - 1;
        $verifikator = DB::table('users')->where('email', 'verifikator@sim-pajakda.test')->value('id')
            ?? DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');

        // Kurang bayar → ditindaklanjuti SKPD Kurang Bayar.
        $this->pastikanPemeriksaan('PBJT-MAKMIN', 5, $tahun, $verifikator, 'KURANG_BAYAR', 150_000, 'Omzet bulan Mei lebih besar dari yang dilaporkan.');

        // Kurang bayar → ditindaklanjuti STPD (kekurangan pajak).
        $this->pastikanPemeriksaan('MBLB', 1, $tahun, $verifikator, 'KURANG_BAYAR', 120_000, 'Volume pengambilan pasir lebih besar dari laporan.');

        // Kurang bayar → ditindaklanjuti STPD (kekurangan pajak).
        $this->pastikanPemeriksaan('PBJT-PARKIR', 2, $tahun, $verifikator, 'KURANG_BAYAR', 130_000, 'Pendapatan parkir bulan Februari lebih besar dari laporan.');

        // Sesuai → tidak ada tagihan tambahan.
        $this->pastikanPemeriksaan('PBJT-HOTEL', 2, $tahun, $verifikator, 'SESUAI', 200_000, 'Laporan sesuai dengan dokumen.');
    }

    /** Buat satu pemeriksaan SPTPD bila belum ada (idempotent). */
    private function pastikanPemeriksaan(
        string $kodePajak,
        int $bulan,
        int $tahun,
        ?int $verifikatorId,
        string $hasil,
        float $pajakSeharusnya,
        string $catatan,
    ): PemeriksaanSptpd {
        $jenisPajak = JenisPajak::where('kode_pajak', $kodePajak)->firstOrFail();

        $objekPajak = ObjekPajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('status', 'AKTIF')
            ->orderBy('id')
            ->firstOrFail();

        $periode = PeriodePajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('kode_periode', sprintf('%04d-%02d', $tahun, $bulan))
            ->firstOrFail();

        $sptpd = Sptpd::where('objek_pajak_id', $objekPajak->id)
            ->where('periode_pajak_id', $periode->id)
            ->where('nomor_revisi', 1)
            ->firstOrFail();

        $existing = PemeriksaanSptpd::where('sptpd_id', $sptpd->id)
            ->where('hasil_pemeriksaan', $hasil)
            ->first();

        if ($existing) {
            return $existing;
        }

        $pajakTerutang = (float) $sptpd->pajak_terutang;
        $selisih = $hasil === 'KURANG_BAYAR'
            ? round(max(0, $pajakSeharusnya - $pajakTerutang), 2)
            : 0.0;

        $tanggalPeriksa = Carbon::parse($periode->tanggal_akhir)->addDays(20)->setTime(11, 0);

        return PemeriksaanSptpd::create([
            'sptpd_id' => $sptpd->id,
            'verifikator_id' => $verifikatorId,
            'hasil_pemeriksaan' => $hasil,
            'pajak_seharusnya' => $pajakSeharusnya,
            'selisih' => $selisih,
            'catatan' => $catatan,
            'tanggal_pemeriksaan' => $tanggalPeriksa,
        ]);
    }
}
