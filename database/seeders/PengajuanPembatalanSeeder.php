<?php

namespace Database\Seeders;

use App\Models\Billing;
use App\Models\Pembayaran;
use App\Models\PengajuanPembatalan;
use Carbon\Carbon;
use Database\Seeders\Concerns\FindsPajakData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh pengajuan pembatalan billing / pembayaran:
 * - DISETUJUI: membatalkan billing SPTPD salah lapor (diganti pembetulan)
 *   dan membatalkan pembayaran salah input nominal.
 * - MENUNGGU: pembatalan billing yang belum diputus pimpinan.
 * - DITOLAK: permintaan pembatalan yang tidak memenuhi syarat.
 */
class PengajuanPembatalanSeeder extends Seeder
{
    use FindsPajakData;

    public function run(): void
    {
        $tahun = (int) now()->year - 1;

        $kasirId = DB::table('users')->where('email', 'kasir@sim-pajakda.test')->value('id');
        $pimpinanId = DB::table('users')->where('email', 'pimpinan@sim-pajakda.test')->value('id');

        if (! $kasirId) {
            return;
        }

        // 1. DISETUJUI — pembatalan billing SPTPD Hiburan bulan 2 revisi 1
        //    (digantikan SPTPD pembetulan).
        $billingHiburanLama = $this->billingSptpd('PBJT-HIBURAN', $tahun, 2, 1);
        if ($billingHiburanLama) {
            $this->pastikanPengajuan(
                ['billing_id' => $billingHiburanLama->id],
                [
                    'diajukan_oleh' => $kasirId,
                    'disetujui_oleh' => $pimpinanId,
                    'alasan' => 'Billing salah lapor karena SPTPD sudah dibetulkan.',
                    'status' => 'DISETUJUI',
                    'tanggal_pengajuan' => Carbon::parse($billingHiburanLama->tanggal_terbit)->addDays(2)->setTime(11, 0),
                    'tanggal_persetujuan' => Carbon::parse($billingHiburanLama->tanggal_terbit)->addDays(3)->setTime(9, 0),
                    'catatan_persetujuan' => 'Disetujui, billing diganti hasil pembetulan.',
                ]
            );
        }

        // 2. DISETUJUI — pembatalan pembayaran pada billing Listrik bulan 1
        //    (salah input nominal).
        $billingListrik = $this->billingSptpd('PBJT-LISTRIK', $tahun, 1, 1);
        if ($billingListrik) {
            $pembayaranBatal = Pembayaran::where('billing_id', $billingListrik->id)
                ->where('status', 'DIBATALKAN')
                ->first();

            if ($pembayaranBatal) {
                $this->pastikanPengajuan(
                    ['pembayaran_id' => $pembayaranBatal->id],
                    [
                        'diajukan_oleh' => $kasirId,
                        'disetujui_oleh' => $pimpinanId,
                        'alasan' => 'Salah input nominal pembayaran.',
                        'status' => 'DISETUJUI',
                        'tanggal_pengajuan' => Carbon::parse($pembayaranBatal->tanggal_bayar)->addDay()->setTime(11, 0),
                        'tanggal_persetujuan' => Carbon::parse($pembayaranBatal->tanggal_bayar)->addDays(2)->setTime(9, 0),
                        'catatan_persetujuan' => 'Disetujui, pembayaran dibatalkan dan billing kembali belum bayar.',
                    ]
                );
            }
        }

        // 3. MENUNGGU — pembatalan billing Parkir bulan 2 (belum diputus).
        $billingParkir = $this->billingSptpd('PBJT-PARKIR', $tahun, 2, 1);
        if ($billingParkir) {
            $this->pastikanPengajuan(
                ['billing_id' => $billingParkir->id],
                [
                    'diajukan_oleh' => $kasirId,
                    'disetujui_oleh' => null,
                    'alasan' => 'Wajib pajak mengajukan pembatalan karena objek sudah tidak beroperasi.',
                    'status' => 'MENUNGGU',
                    'tanggal_pengajuan' => Carbon::parse($billingParkir->tanggal_terbit)->addDays(5)->setTime(11, 0),
                ]
            );
        }

        // 4. DITOLAK — permintaan pembatalan billing Walet bulan 1 yang sudah lunas.
        $billingWalet = $this->billingSptpd('WALET', $tahun, 1, 1);
        if ($billingWalet) {
            $this->pastikanPengajuan(
                ['billing_id' => $billingWalet->id, 'status' => 'DITOLAK'],
                [
                    'diajukan_oleh' => $kasirId,
                    'disetujui_oleh' => $pimpinanId,
                    'alasan' => 'Wajib pajak meminta pembatalan setelah membayar.',
                    'status' => 'DITOLAK',
                    'tanggal_pengajuan' => Carbon::parse($billingWalet->tanggal_terbit)->addDays(6)->setTime(11, 0),
                    'tanggal_persetujuan' => Carbon::parse($billingWalet->tanggal_terbit)->addDays(7)->setTime(9, 0),
                    'catatan_persetujuan' => 'Ditolak, billing sudah lunas dan tidak ada dasar pembatalan.',
                ]
            );
        }
    }

    /** Buat pengajuan pembatalan bila belum ada (idempotent). */
    private function pastikanPengajuan(array $kunci, array $data): PengajuanPembatalan
    {
        $existing = PengajuanPembatalan::where($kunci)->first();

        return $existing ?? PengajuanPembatalan::create($kunci + $data);
    }
}
