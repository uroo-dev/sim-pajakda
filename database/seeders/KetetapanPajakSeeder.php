<?php

namespace Database\Seeders;

use App\Models\JenisPajak;
use App\Models\KetetapanPajak;
use App\Models\ObjekPajak;
use App\Models\PemeriksaanSptpd;
use App\Models\PendataanObjek;
use App\Models\PeriodePajak;
use App\Models\Sptpd;
use App\Models\TarifPajak;
use Carbon\Carbon;
use Database\Seeders\Concerns\HasNomorDokumen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh ketetapan pajak (SKPD) tahun sebelumnya:
 * - SKPD dari pendataan Reklame lalu dibetulkan,
 * - SKPD Kurang Bayar dari hasil pemeriksaan SPTPD.
 */
class KetetapanPajakSeeder extends Seeder
{
    use HasNomorDokumen;

    public function run(): void
    {
        $tahun = (int) now()->year - 1;
        $verifikator = DB::table('users')->where('email', 'verifikator@sim-pajakda.test')->first()
            ?? DB::table('users')->where('email', 'admin@sim-pajakda.test')->first();

        $this->seedSkpdReklame($tahun, $verifikator);
        $this->seedSkpdKurangBayar($tahun, $verifikator);
    }

    /** SKPD dari pendataan objek Reklame beserta pembetulannya. */
    private function seedSkpdReklame(int $tahun, object $verifikator): void
    {
        $jenisPajak = JenisPajak::where('kode_pajak', 'REKLAME')->firstOrFail();
        $objekPajak = ObjekPajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('status', 'AKTIF')
            ->orderBy('id')
            ->firstOrFail();
        $periode = PeriodePajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('kode_periode', sprintf('%04d', $tahun))
            ->firstOrFail();

        $pendataan = PendataanObjek::where('objek_pajak_id', $objekPajak->id)
            ->where('periode_pajak_id', $periode->id)
            ->where('status', 'DITETAPKAN')
            ->first();

        if (! $pendataan) {
            return;
        }

        $tarif = TarifPajak::where('jenis_pajak_id', $jenisPajak->id)
            ->orderByDesc('tanggal_mulai')
            ->firstOrFail();

        $skpd = $this->pastikanKetetapan(
            ['pendataan_objek_id' => $pendataan->id],
            function () use ($pendataan, $tarif, $verifikator, $tahun): KetetapanPajak {
                $dasar = (float) $pendataan->dasar_pengenaan;
                $pajakPokok = $this->hitungPajak($dasar, $tarif);
                $tanggal = Carbon::create($tahun, 2, 15)->setTime(10, 0);
                $jatuhTempo = $tanggal->copy()->addDays(30);

                return KetetapanPajak::create([
                    'wajib_pajak_id' => $pendataan->wajib_pajak_id,
                    'objek_pajak_id' => $pendataan->objek_pajak_id,
                    'jenis_pajak_id' => $pendataan->jenis_pajak_id,
                    'periode_pajak_id' => $pendataan->periode_pajak_id,
                    'pendataan_objek_id' => $pendataan->id,
                    'pemeriksaan_sptpd_id' => null,
                    'nomor_ketetapan' => $this->nomorDokumen('SKPD', $tahun),
                    'jenis_ketetapan' => 'SKPD',
                    'dasar_pengenaan' => $dasar,
                    'jenis_tarif_snapshot' => $tarif->jenis_tarif,
                    'tarif_snapshot' => (float) $tarif->tarif,
                    'pajak_pokok' => $pajakPokok,
                    'total_ketetapan' => $pajakPokok,
                    'perhitungan_snapshot' => [
                        'dasar_pengenaan' => $dasar,
                        'jenis_tarif' => $tarif->jenis_tarif,
                        'tarif' => (float) $tarif->tarif,
                        'pajak_pokok' => $pajakPokok,
                    ],
                    'tanggal_ketetapan' => $tanggal->toDateString(),
                    'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
                    'ditetapkan_oleh' => $verifikator->id,
                    'nama_penandatangan' => $verifikator->name,
                    'jabatan_penandatangan' => $verifikator->jabatan,
                    'status' => 'DITETAPKAN',
                    'dikunci_pada' => $tanggal,
                ]);
            }
        );

        // Pembetulan SKPD: dasar pengenaan naik menjadi 2.500.000.
        $this->pastikanKetetapan(
            ['ketetapan_sebelumnya_id' => $skpd->id],
            function () use ($skpd, $tarif, $verifikator, $tahun): KetetapanPajak {
                $dasar = 2_500_000.0;
                $pajakPokok = $this->hitungPajak($dasar, $tarif);
                $tanggal = Carbon::create($tahun, 3, 1)->setTime(10, 0);
                $jatuhTempo = $tanggal->copy()->addDays(30);

                return KetetapanPajak::create([
                    'wajib_pajak_id' => $skpd->wajib_pajak_id,
                    'objek_pajak_id' => $skpd->objek_pajak_id,
                    'jenis_pajak_id' => $skpd->jenis_pajak_id,
                    'periode_pajak_id' => $skpd->periode_pajak_id,
                    'pendataan_objek_id' => null,
                    'pemeriksaan_sptpd_id' => null,
                    'ketetapan_sebelumnya_id' => $skpd->id,
                    'nomor_ketetapan' => $this->nomorDokumen('SKPD', $tahun),
                    'jenis_ketetapan' => $skpd->jenis_ketetapan,
                    'dasar_pengenaan' => $dasar,
                    'jenis_tarif_snapshot' => $tarif->jenis_tarif,
                    'tarif_snapshot' => (float) $tarif->tarif,
                    'pajak_pokok' => $pajakPokok,
                    'total_ketetapan' => $pajakPokok,
                    'perhitungan_snapshot' => [
                        'dasar_pengenaan' => $dasar,
                        'jenis_tarif' => $tarif->jenis_tarif,
                        'tarif' => (float) $tarif->tarif,
                        'pajak_pokok' => $pajakPokok,
                        'pembetulan_dari' => $skpd->nomor_ketetapan,
                    ],
                    'tanggal_ketetapan' => $tanggal->toDateString(),
                    'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
                    'ditetapkan_oleh' => $verifikator->id,
                    'nama_penandatangan' => $verifikator->name,
                    'jabatan_penandatangan' => $verifikator->jabatan,
                    'status' => 'DITETAPKAN',
                    'dikunci_pada' => $tanggal,
                    'catatan' => 'Pembetulan dasar pengenaan berdasarkan hasil pemeriksaan ulang.',
                ]);
            }
        );

        $skpd->update(['status' => 'DIPERBAIKI']);
    }

    /** SKPD Kurang Bayar dari hasil pemeriksaan SPTPD PBJT Makanan & Minuman. */
    private function seedSkpdKurangBayar(int $tahun, object $verifikator): void
    {
        $jenisPajak = JenisPajak::where('kode_pajak', 'PBJT-MAKMIN')->firstOrFail();
        $objekPajak = ObjekPajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('status', 'AKTIF')
            ->orderBy('id')
            ->firstOrFail();
        $periode = PeriodePajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('kode_periode', sprintf('%04d-05', $tahun))
            ->firstOrFail();

        $sptpd = Sptpd::where('objek_pajak_id', $objekPajak->id)
            ->where('periode_pajak_id', $periode->id)
            ->where('nomor_revisi', 1)
            ->firstOrFail();

        $pemeriksaan = PemeriksaanSptpd::where('sptpd_id', $sptpd->id)
            ->where('hasil_pemeriksaan', 'KURANG_BAYAR')
            ->first();

        if (! $pemeriksaan) {
            return;
        }

        $this->pastikanKetetapan(
            ['pemeriksaan_sptpd_id' => $pemeriksaan->id],
            function () use ($sptpd, $pemeriksaan, $verifikator, $tahun): KetetapanPajak {
                $tanggal = Carbon::parse($pemeriksaan->tanggal_pemeriksaan)->addDays(2)->setTime(10, 0);
                $jatuhTempo = $tanggal->copy()->addDays(30);
                $pajakPokok = (float) $pemeriksaan->selisih;

                return KetetapanPajak::create([
                    'wajib_pajak_id' => $sptpd->wajib_pajak_id,
                    'objek_pajak_id' => $sptpd->objek_pajak_id,
                    'jenis_pajak_id' => $sptpd->jenis_pajak_id,
                    'periode_pajak_id' => $sptpd->periode_pajak_id,
                    'pendataan_objek_id' => null,
                    'pemeriksaan_sptpd_id' => $pemeriksaan->id,
                    'nomor_ketetapan' => $this->nomorDokumen('SKPD', $tahun),
                    'jenis_ketetapan' => 'SKPD_KURANG_BAYAR',
                    'dasar_pengenaan' => (float) $sptpd->dasar_pengenaan,
                    'jenis_tarif_snapshot' => $sptpd->jenis_tarif_snapshot,
                    'tarif_snapshot' => (float) $sptpd->tarif_snapshot,
                    'pajak_pokok' => $pajakPokok,
                    'total_ketetapan' => $pajakPokok,
                    'perhitungan_snapshot' => [
                        'dasar' => (float) $sptpd->dasar_pengenaan,
                        'jenis_tarif' => $sptpd->jenis_tarif_snapshot,
                        'tarif' => (float) $sptpd->tarif_snapshot,
                        'pajak_terutang_sptpd' => (float) $sptpd->pajak_terutang,
                        'pajak_seharusnya' => (float) $pemeriksaan->pajak_seharusnya,
                        'selisih' => $pajakPokok,
                    ],
                    'tanggal_ketetapan' => $tanggal->toDateString(),
                    'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
                    'ditetapkan_oleh' => $verifikator->id,
                    'nama_penandatangan' => $verifikator->name,
                    'jabatan_penandatangan' => $verifikator->jabatan,
                    'status' => 'DITETAPKAN',
                    'dikunci_pada' => $tanggal,
                    'catatan' => 'SKPD Kurang Bayar hasil pemeriksaan SPTPD.',
                ]);
            }
        );
    }

    /** Ambil ketetapan yang sudah ada atau buat baru lewat closure. */
    private function pastikanKetetapan(array $kunci, callable $buat): KetetapanPajak
    {
        $existing = KetetapanPajak::where($kunci)->first();

        return $existing ?? $buat();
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
