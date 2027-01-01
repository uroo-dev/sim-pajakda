<?php

namespace Database\Seeders;

use App\Models\JenisPajak;
use App\Models\ObjekPajak;
use App\Models\PemeriksaanSptpd;
use App\Models\PeriodePajak;
use App\Models\Sptpd;
use App\Models\Stpd;
use Carbon\Carbon;
use Database\Seeders\Concerns\HasNomorDokumen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh STPD (Surat Tagihan Pajak Daerah) dari hasil pemeriksaan SPTPD
 * yang kurang bayar.
 */
class StpdSeeder extends Seeder
{
    use HasNomorDokumen;

    public function run(): void
    {
        $tahun = (int) now()->year - 1;
        $verifikator = DB::table('users')->where('email', 'verifikator@sim-pajakda.test')->value('id')
            ?? DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');

        $this->pastikanStpd('MBLB', 1, $tahun, $verifikator, 'Kekurangan pembayaran pajak hasil pemeriksaan SPTPD MBLB.');
        $this->pastikanStpd('PBJT-PARKIR', 2, $tahun, $verifikator, 'Kekurangan pembayaran pajak hasil pemeriksaan SPTPD Parkir.');
    }

    /** Buat STPD dari pemeriksaan SPTPD bila belum ada (idempotent). */
    private function pastikanStpd(
        string $kodePajak,
        int $bulan,
        int $tahun,
        ?int $penerbitId,
        string $dasarTagihan,
    ): ?Stpd {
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

        $pemeriksaan = PemeriksaanSptpd::where('sptpd_id', $sptpd->id)
            ->where('hasil_pemeriksaan', 'KURANG_BAYAR')
            ->first();

        if (! $pemeriksaan) {
            return null;
        }

        $existing = Stpd::where('pemeriksaan_sptpd_id', $pemeriksaan->id)->first();
        if ($existing) {
            return $existing;
        }

        $kekurangan = round((float) $pemeriksaan->selisih, 2);
        $tanggalTerbit = Carbon::parse($pemeriksaan->tanggal_pemeriksaan)->addDays(10)->setTime(10, 0);
        $jatuhTempo = $tanggalTerbit->copy()->addDays(30);

        return Stpd::create([
            'wajib_pajak_id' => $sptpd->wajib_pajak_id,
            'objek_pajak_id' => $sptpd->objek_pajak_id,
            'periode_pajak_id' => $sptpd->periode_pajak_id,
            'pemeriksaan_sptpd_id' => $pemeriksaan->id,
            'ketetapan_pajak_id' => null,
            'billing_asal_id' => null,
            'nomor_stpd' => $this->nomorDokumen('STPD', $tahun),
            'jenis_tagihan' => 'KEKURANGAN_PAJAK',
            'dasar_tagihan' => $dasarTagihan,
            'jumlah_kekurangan' => $kekurangan,
            'jumlah_denda' => 0,
            'total_tagihan' => $kekurangan,
            'tanggal_terbit' => $tanggalTerbit->toDateString(),
            'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
            'diterbitkan_oleh' => $penerbitId,
            'status' => 'DITERBITKAN',
        ]);
    }
}
