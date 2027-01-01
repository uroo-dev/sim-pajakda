<?php

namespace Database\Seeders;

use App\Models\JenisPajak;
use App\Models\ObjekPajak;
use App\Models\PendataanObjek;
use App\Models\PeriodePajak;
use App\Models\RiwayatStatusPendataanObjek;
use Carbon\Carbon;
use Database\Seeders\Concerns\HasNomorDokumen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh pendataan objek untuk jenis pajak OFFICIAL (Reklame dan Air Tanah)
 * pada tahun sebelumnya agar riwayat transaksi terisi.
 */
class PendataanObjekSeeder extends Seeder
{
    use HasNomorDokumen;

    public function run(): void
    {
        $tahun = (int) now()->year - 1;

        $petugas = DB::table('users')->where('email', 'pendataan@sim-pajakda.test')->value('id')
            ?? DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');
        $verifikator = DB::table('users')->where('email', 'verifikator@sim-pajakda.test')->value('id')
            ?? $petugas;

        // 1. Reklame tahunan — sudah ditetapkan menjadi SKPD.
        $this->pastikanPendataan(
            kodePajak: 'REKLAME',
            kodePeriode: sprintf('%04d', $tahun),
            dasarPengenaan: 2_000_000,
            status: 'DITETAPKAN',
            tanggalPendataan: Carbon::create($tahun, 2, 10),
            petugasId: $petugas,
            verifikatorId: $verifikator,
            hasilSurvei: 'Reklame terpasang 12 bulan di Jl. Sudirman.',
        );

        // 2. Air tanah bulan Februari — menunggu penetapan SKPD.
        $this->pastikanPendataan(
            kodePajak: 'AIR-TANAH',
            kodePeriode: sprintf('%04d-02', $tahun),
            dasarPengenaan: 5_000_000,
            status: 'MENUNGGU_PENETAPAN',
            tanggalPendataan: Carbon::create($tahun, 2, 5),
            petugasId: $petugas,
            verifikatorId: null,
            hasilSurvei: 'Pengambilan air tanah 30 m3/bulan untuk operasional hotel.',
        );

        // 3. Air tanah bulan Maret — masih draft.
        $this->pastikanPendataan(
            kodePajak: 'AIR-TANAH',
            kodePeriode: sprintf('%04d-03', $tahun),
            dasarPengenaan: 3_000_000,
            status: 'DRAFT',
            tanggalPendataan: Carbon::create($tahun, 3, 4),
            petugasId: $petugas,
            verifikatorId: null,
            hasilSurvei: 'Draft pendataan awal.',
        );
    }

    /** Buat pendataan beserta riwayat statusnya bila belum ada (idempotent). */
    private function pastikanPendataan(
        string $kodePajak,
        string $kodePeriode,
        float $dasarPengenaan,
        string $status,
        Carbon $tanggalPendataan,
        ?int $petugasId,
        ?int $verifikatorId,
        string $hasilSurvei,
    ): PendataanObjek {
        $jenisPajak = JenisPajak::where('kode_pajak', $kodePajak)->firstOrFail();

        $objekPajak = ObjekPajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('status', 'AKTIF')
            ->orderBy('id')
            ->firstOrFail();

        $periode = PeriodePajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('kode_periode', $kodePeriode)
            ->firstOrFail();

        $existing = PendataanObjek::where('objek_pajak_id', $objekPajak->id)
            ->where('periode_pajak_id', $periode->id)
            ->first();

        if ($existing) {
            $this->catatRiwayatStatus($existing, $petugasId, $verifikatorId);

            return $existing;
        }

        $dikirim = in_array($status, ['MENUNGGU_PENETAPAN', 'DITETAPKAN'], true);
        $diverifikasi = $status === 'DITETAPKAN';

        $pendataan = PendataanObjek::create([
            'wajib_pajak_id' => $objekPajak->wajib_pajak_id,
            'objek_pajak_id' => $objekPajak->id,
            'jenis_pajak_id' => $jenisPajak->id,
            'periode_pajak_id' => $periode->id,
            'petugas_id' => $petugasId,
            'diverifikasi_oleh' => $diverifikasi ? $verifikatorId : null,
            'nomor_pendataan' => $this->nomorDokumen('PDT', (int) now()->year - 1),
            'tanggal_pendataan' => $tanggalPendataan->toDateString(),
            'dasar_pengenaan' => $dasarPengenaan,
            'detail_perhitungan' => ['dasar_pengenaan' => $dasarPengenaan],
            'hasil_survei' => $hasilSurvei,
            'latitude' => -6.2,
            'longitude' => 106.8,
            'status' => $status,
            'tanggal_pengiriman' => $dikirim ? $tanggalPendataan->copy()->addDays(1)->setTime(9, 0) : null,
            'tanggal_verifikasi' => $diverifikasi ? $tanggalPendataan->copy()->addDays(5)->setTime(10, 0) : null,
            'catatan_verifikasi' => $diverifikasi ? 'Data sesuai hasil survei lapangan.' : null,
        ]);

        $this->catatRiwayatStatus($pendataan, $petugasId, $verifikatorId);

        return $pendataan;
    }

    /** Catat perubahan status pendataan secara idempotent. */
    private function catatRiwayatStatus(PendataanObjek $pendataan, ?int $petugasId, ?int $verifikatorId): void
    {
        $tahapan = [[null, 'DRAFT', 'Pendataan dibuat.', $petugasId]];

        if (in_array($pendataan->status, ['MENUNGGU_PENETAPAN', 'DITETAPKAN'], true)) {
            $tahapan[] = ['DRAFT', 'MENUNGGU_PENETAPAN', 'Pendataan dikirim ke antrean penetapan.', $petugasId];
        }

        if ($pendataan->status === 'DITETAPKAN') {
            $tahapan[] = ['MENUNGGU_PENETAPAN', 'DITETAPKAN', 'SKPD ditetapkan.', $verifikatorId ?? $petugasId];
        }

        foreach ($tahapan as [$sebelum, $baru, $catatan, $pengubah]) {
            RiwayatStatusPendataanObjek::firstOrCreate(
                [
                    'pendataan_objek_id' => $pendataan->id,
                    'status_baru' => $baru,
                ],
                [
                    'diubah_oleh' => $pengubah ?? $petugasId,
                    'status_sebelumnya' => $sebelum,
                    'catatan' => $catatan,
                ]
            );
        }
    }
}
