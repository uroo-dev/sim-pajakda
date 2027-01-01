<?php

namespace Database\Seeders;

use App\Models\JenisPajak;
use App\Models\ObjekPajak;
use App\Models\PengingatPelaporan;
use App\Models\PeriodePajak;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh pengingat pelaporan (WhatsApp) untuk periode tahun sebelumnya
 * pada objek pajak SELF yang belum menyampaikan SPTPD.
 */
class PengingatPelaporanSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = (int) now()->year - 1;
        $verifikatorId = DB::table('users')->where('email', 'verifikator@sim-pajakda.test')->value('id')
            ?? DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');

        if (! $verifikatorId) {
            return;
        }

        // [kode pajak, bulan, status pengingat]
        $daftar = [
            ['PBJT-MAKMIN', 11, 'SUDAH_DIHUBUNGI'],
            ['PBJT-MAKMIN', 12, 'BELUM_DIHUBUNGI'],
            ['PBJT-HOTEL', 12, 'BELUM_DIHUBUNGI'],
            ['PBJT-HIBURAN', 12, 'SUDAH_DIHUBUNGI'],
            ['PBJT-PARKIR', 12, 'BELUM_DIHUBUNGI'],
        ];

        foreach ($daftar as [$kodePajak, $bulan, $status]) {
            $this->pastikanPengingat($kodePajak, $bulan, $tahun, $status, $verifikatorId);
        }
    }

    /** Buat pengingat bila belum ada untuk objek + periode (idempotent). */
    private function pastikanPengingat(
        string $kodePajak,
        int $bulan,
        int $tahun,
        string $status,
        int $verifikatorId,
    ): void {
        $jenisPajak = JenisPajak::where('kode_pajak', $kodePajak)->first();
        if (! $jenisPajak) {
            return;
        }

        $objekPajak = ObjekPajak::with('wajibPajak')
            ->where('jenis_pajak_id', $jenisPajak->id)
            ->where('status', 'AKTIF')
            ->orderBy('id')
            ->first();

        $periode = PeriodePajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('kode_periode', sprintf('%04d-%02d', $tahun, $bulan))
            ->first();

        if (! $objekPajak || ! $periode) {
            return;
        }

        $existing = PengingatPelaporan::where('objek_pajak_id', $objekPajak->id)
            ->where('periode_pajak_id', $periode->id)
            ->first();

        if ($existing) {
            return;
        }

        $wajibPajak = $objekPajak->wajibPajak;
        $nomorHp = $this->normalisasiNomor((string) ($wajibPajak?->no_hp ?? '081234567890'));
        $tanggalDihubungi = $status === 'SUDAH_DIHUBUNGI'
            ? Carbon::parse($periode->tanggal_akhir)->addDays(20)->setTime(10, 0)
            : null;

        PengingatPelaporan::create([
            'wajib_pajak_id' => $objekPajak->wajib_pajak_id,
            'objek_pajak_id' => $objekPajak->id,
            'periode_pajak_id' => $periode->id,
            'dikirim_oleh' => $verifikatorId,
            'nomor_hp' => $nomorHp,
            'pesan' => sprintf(
                'Halo %s, kami mengingatkan pelaporan %s periode %s untuk objek %s (NOPD %s) belum dilaporkan. Mohon segera lapor SPTPD. Terima kasih.',
                $wajibPajak?->nama_wp ?? 'Wajib Pajak',
                $jenisPajak->nama_pajak,
                $periode->kode_periode,
                $objekPajak->nama_objek,
                $objekPajak->nopd,
            ),
            'status' => $status,
            'tanggal_dihubungi' => $tanggalDihubungi,
        ]);
    }

    /** Normalisasi nomor HP ke format internasional 62 tanpa plus. */
    private function normalisasiNomor(string $noHp): string
    {
        $nomor = preg_replace('/[^0-9+]/', '', trim($noHp));
        $nomor = ltrim($nomor, '+');

        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        } elseif (! str_starts_with($nomor, '62')) {
            $nomor = '62'.$nomor;
        }

        return $nomor;
    }
}
