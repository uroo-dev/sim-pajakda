<?php

namespace Database\Seeders;

use App\Models\AturanDenda;
use App\Models\Billing;
use App\Models\MetodePembayaran;
use App\Models\ObjekPajak;
use App\Models\Pembayaran;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\Concerns\FindsPajakData;
use Database\Seeders\Concerns\HasNomorDokumen;
use Illuminate\Database\Seeder;

/**
 * Data contoh pembayaran billing tahun sebelumnya.
 * - Billing LUNAS → pembayaran BERHASIL.
 * - Dua billing contoh sengaja dibuat pembayarannya DIBATALKAN
 *   (satu karena pembatalan billing, satu karena pembatalan pembayaran).
 */
class PembayaranSeeder extends Seeder
{
    use FindsPajakData;
    use HasNomorDokumen;

    /** Metode pembayaran yang dipakai bergiliran untuk pembayaran lunas. */
    private const METODE_GILIRAN = ['TUNAI', 'TRANSFER', 'QRIS', 'DEBIT'];

    public function run(): void
    {
        $kasirId = User::whereHas('role', fn ($query) => $query->where('kode_role', 'SUPER_ADMIN'))
            ->value('id');

        if (! $kasirId) {
            throw new \RuntimeException('User SUPER_ADMIN tidak ditemukan untuk kasir demo.');
        }

        $kasirId = (int) $kasirId;
        $tahun = (int) now()->year - 1;

        // 1. Pembayaran BERHASIL untuk semua billing berstatus LUNAS.
        $index = 0;
        foreach (Billing::where('status', 'LUNAS')->orderBy('id')->get() as $billing) {
            $this->pastikanPembayaran(
                $billing,
                self::METODE_GILIRAN[$index % count(self::METODE_GILIRAN)],
                'BERHASIL',
                $this->tanggalBayar($billing),
                $kasirId,
            );
            $index++;
        }

        // 2. Pembayaran DIBATALKAN pada billing HIBURAN bulan 2 revisi 1
        //    (billing-nya ikut dibatalkan melalui pengajuan pembatalan billing).
        $billingHiburanLama = $this->billingSptpd('PBJT-HIBURAN', $tahun, 2, 1);
        if ($billingHiburanLama) {
            $this->pastikanPembayaran(
                $billingHiburanLama,
                'TUNAI',
                'DIBATALKAN',
                Carbon::parse($billingHiburanLama->tanggal_terbit)->addDays(4)->setTime(10, 0),
                $kasirId,
            );
        }

        // 3. Pembayaran DIBATALKAN pada billing LISTRIK bulan 1
        //    (pembayaran salah input, dibatalkan lewat pengajuan pembatalan pembayaran).
        $billingListrik = $this->billingSptpd('PBJT-LISTRIK', $tahun, 1, 1);
        if ($billingListrik) {
            $this->pastikanPembayaran(
                $billingListrik,
                'TRANSFER',
                'DIBATALKAN',
                Carbon::parse($billingListrik->tanggal_terbit)->addDays(4)->setTime(10, 0),
                $kasirId,
            );
        }
    }

    /** Buat pembayaran bila belum ada untuk billing + status tersebut (idempotent). */
    private function pastikanPembayaran(
        Billing $billing,
        string $kodeMetode,
        string $status,
        Carbon $tanggalBayar,
        int $kasirId,
    ): ?Pembayaran {
        if (Pembayaran::where('billing_id', $billing->id)->where('status', $status)->exists()) {
            return null;
        }

        $metodeId = MetodePembayaran::where('kode_metode', $kodeMetode)->value('id');
        if (! $metodeId) {
            return null;
        }

        $tahun = (int) $tanggalBayar->format('Y');

        return Pembayaran::create([
            'billing_id' => $billing->id,
            'metode_pembayaran_id' => $metodeId,
            'kasir_id' => $kasirId,
            'nomor_transaksi' => $this->nomorDokumen('TRX', $tahun),
            'nomor_sts' => $this->nomorDokumen('STS', $tahun),
            'jumlah_pokok' => round((float) $billing->jumlah_pokok, 2),
            'jumlah_denda' => round((float) $billing->jumlah_denda, 2),
            'jumlah_bayar' => round((float) $billing->jumlah_total, 2),
            'referensi_transaksi' => $status === 'DIBATALKAN' ? 'Salah input nominal pembayaran.' : null,
            'tanggal_bayar' => $tanggalBayar,
            'status' => $status,
        ]);
    }

    /** Tanggal bayar: mengikuti tanggal perhitungan denda bila billing kena denda. */
    private function tanggalBayar(Billing $billing): Carbon
    {
        $denda = (float) $billing->jumlah_denda;

        if ($denda > 0) {
            $jenisPajakId = ObjekPajak::find($billing->objek_pajak_id)?->jenis_pajak_id;
            $aturan = AturanDenda::where('jenis_pajak_id', $jenisPajakId)
                ->orderBy('tanggal_mulai')
                ->first();

            $persentasePerBulan = (float) ($aturan?->persentase_per_bulan ?? 2);
            $pokok = (float) $billing->jumlah_pokok;
            $bulan = $pokok > 0 && $persentasePerBulan > 0
                ? max(1, (int) round($denda / ($pokok * $persentasePerBulan / 100)))
                : 1;

            return Carbon::parse($billing->tanggal_jatuh_tempo)
                ->addDays($bulan * 30 - 15)
                ->setTime(10, 0);
        }

        return Carbon::parse($billing->tanggal_terbit)->addDays(3)->setTime(10, 0);
    }
}
