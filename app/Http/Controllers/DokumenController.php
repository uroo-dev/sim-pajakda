<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\KetetapanPajak;
use App\Models\ObjekPajak;
use App\Models\Pembayaran;
use App\Models\Sptpd;
use App\Models\WajibPajak;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class DokumenController extends Controller
{
    public function sptpd(Sptpd $sptpd): Response
    {
        abort_unless(filled($sptpd->nomor_sptpd), 404);
        $sptpd->load(['wajibPajak', 'objekPajak', 'jenisPajak', 'periodePajak']);
        $this->pastikanPemilik($sptpd->wajib_pajak_id);

        return $this->stream('Surat Pemberitahuan Pajak Daerah', $sptpd->nomor_sptpd, [
            'Identitas wajib pajak' => ['Nama' => $sptpd->wajibPajak?->nama_wp, 'NPWPD' => $sptpd->wajibPajak?->npwpd, 'Alamat' => $sptpd->wajibPajak?->alamat],
            'Objek dan periode' => ['Objek pajak' => $sptpd->objekPajak?->nama_objek, 'NOPD' => $sptpd->objekPajak?->nopd, 'Jenis pajak' => $sptpd->jenisPajak?->nama_pajak, 'Periode' => $sptpd->periodePajak?->kode_periode],
            'Perhitungan pajak' => ['Dasar pengenaan' => $this->rupiah($sptpd->dasar_pengenaan), 'Jenis tarif' => $sptpd->jenis_tarif_snapshot, 'Tarif' => $sptpd->tarif_snapshot, 'Pajak terutang' => $this->rupiah($sptpd->pajak_terutang), 'Jenis laporan' => $sptpd->jenis_laporan, 'Status' => $sptpd->status],
        ]);
    }

    public function ketetapan(KetetapanPajak $ketetapanPajak): Response
    {
        abort_unless(filled($ketetapanPajak->nomor_ketetapan), 404);
        $ketetapanPajak->load(['wajibPajak', 'objekPajak', 'jenisPajak', 'periodePajak', 'penetap', 'ketetapanSebelumnya']);
        $this->pastikanPemilik($ketetapanPajak->wajib_pajak_id);

        return $this->stream('Surat Ketetapan Pajak Daerah', $ketetapanPajak->nomor_ketetapan, [
            'Identitas wajib pajak' => ['Nama' => $ketetapanPajak->wajibPajak?->nama_wp, 'NPWPD' => $ketetapanPajak->wajibPajak?->npwpd, 'Alamat' => $ketetapanPajak->wajibPajak?->alamat],
            'Objek dan periode' => ['Objek pajak' => $ketetapanPajak->objekPajak?->nama_objek, 'NOPD' => $ketetapanPajak->objekPajak?->nopd, 'Jenis pajak' => $ketetapanPajak->jenisPajak?->nama_pajak, 'Periode' => $ketetapanPajak->periodePajak?->kode_periode],
            'Penetapan' => ['Jenis ketetapan' => $ketetapanPajak->jenis_ketetapan, 'Tanggal ketetapan' => $ketetapanPajak->tanggal_ketetapan?->format('d/m/Y'), 'Jatuh tempo' => $ketetapanPajak->tanggal_jatuh_tempo?->format('d/m/Y'), 'Dasar pengenaan' => $this->rupiah($ketetapanPajak->dasar_pengenaan), 'Tarif' => $ketetapanPajak->tarif_snapshot, 'Pajak pokok' => $this->rupiah($ketetapanPajak->pajak_pokok), 'Total ketetapan' => $this->rupiah($ketetapanPajak->total_ketetapan), 'Penetap' => $ketetapanPajak->penetap?->name, 'Pembetulan dari' => $ketetapanPajak->ketetapanSebelumnya?->nomor_ketetapan],
        ]);
    }

    public function billing(Billing $billing): Response
    {
        abort_unless(filled($billing->kode_billing), 404);
        $billing->load(['wajibPajak', 'objekPajak', 'sptpd', 'ketetapanPajak']);
        $this->pastikanPemilik($billing->wajib_pajak_id);

        return $this->stream('Surat Tagihan Pajak Daerah', $billing->kode_billing, [
            'Identitas wajib pajak' => ['Nama' => $billing->wajibPajak?->nama_wp, 'NPWPD' => $billing->wajibPajak?->npwpd, 'Alamat' => $billing->wajibPajak?->alamat],
            'Rincian tagihan' => ['Objek pajak' => $billing->objekPajak?->nama_objek, 'NOPD' => $billing->objekPajak?->nopd, 'Sumber dokumen' => $billing->sptpd?->nomor_sptpd ?? $billing->ketetapanPajak?->nomor_ketetapan, 'Tanggal terbit' => $billing->tanggal_terbit?->format('d/m/Y'), 'Jatuh tempo' => $billing->tanggal_jatuh_tempo?->format('d/m/Y'), 'Pokok' => $this->rupiah($billing->jumlah_pokok), 'Denda' => $this->rupiah($billing->jumlah_denda), 'Total' => $this->rupiah($billing->jumlah_total), 'Status' => $billing->status],
        ]);
    }

    public function pembayaran(Pembayaran $pembayaran): Response
    {
        abort_unless(filled($pembayaran->nomor_sts), 404);
        $pembayaran->load(['billing.wajibPajak', 'metodePembayaran']);
        $this->pastikanPemilik($pembayaran->billing?->wajib_pajak_id);

        return $this->stream('Bukti Pembayaran Pajak Daerah', $pembayaran->nomor_sts, [
            'Bukti transaksi' => ['Nomor STS' => $pembayaran->nomor_sts, 'Nomor transaksi' => $pembayaran->nomor_transaksi, 'Tanggal bayar' => $pembayaran->tanggal_bayar?->format('d/m/Y H:i'), 'Metode' => $pembayaran->metodePembayaran?->nama_metode, 'Kode billing' => $pembayaran->billing?->kode_billing, 'Jumlah dibayar' => $this->rupiah($pembayaran->jumlah_bayar), 'Referensi transaksi' => $pembayaran->referensi_transaksi, 'Status' => $pembayaran->status],
            'Wajib pajak' => ['Nama' => $pembayaran->billing?->wajibPajak?->nama_wp, 'NPWPD' => $pembayaran->billing?->wajibPajak?->npwpd],
        ]);
    }

    public function kartuNpwpd(WajibPajak $wajibPajak): Response
    {
        $this->pastikanPemilik($wajibPajak->id);
        abort_unless($wajibPajak->status === 'AKTIF' && filled($wajibPajak->npwpd), 404);
        $wajibPajak->load('kelurahan.kecamatan');

        return $this->stream('Kartu Wajib Pajak Daerah', $wajibPajak->npwpd ?? 'WP-'.$wajibPajak->id, [
            'Identitas wajib pajak' => ['NPWPD' => $wajibPajak->npwpd, 'Nama' => $wajibPajak->nama_wp, 'Jenis wajib pajak' => $wajibPajak->jenis_wp, 'Alamat' => $wajibPajak->alamat, 'Kelurahan' => $wajibPajak->kelurahan?->nama_kelurahan, 'Kecamatan' => $wajibPajak->kelurahan?->kecamatan?->nama_kecamatan, 'Nomor telepon' => $wajibPajak->no_hp, 'Email' => $wajibPajak->email, 'Status' => $wajibPajak->status, 'Tanggal pendaftaran' => $wajibPajak->tanggal_pendaftaran?->format('d/m/Y')],
        ]);
    }

    public function kartuNopd(ObjekPajak $objekPajak): Response
    {
        $objekPajak->load(['wajibPajak', 'jenisPajak', 'kelurahan.kecamatan']);
        $this->pastikanPemilik($objekPajak->wajib_pajak_id);
        abort_unless($objekPajak->status === 'AKTIF' && filled($objekPajak->nopd), 404);
        $atribut = is_array($objekPajak->atribut_tambahan) ? $objekPajak->atribut_tambahan : [];
        $atribut = collect($atribut)->mapWithKeys(fn ($value, $key) => [$key => is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE)])->all();

        return $this->stream('Kartu Objek Pajak Daerah', $objekPajak->nopd ?? 'OP-'.$objekPajak->id, [
            'Identitas objek pajak' => ['NOPD' => $objekPajak->nopd, 'Nama objek' => $objekPajak->nama_objek, 'Alamat' => $objekPajak->alamat_objek, 'Jenis pajak' => $objekPajak->jenisPajak?->nama_pajak, 'Wajib pajak' => $objekPajak->wajibPajak?->nama_wp, 'NPWPD' => $objekPajak->wajibPajak?->npwpd, 'Kelurahan' => $objekPajak->kelurahan?->nama_kelurahan, 'Kecamatan' => $objekPajak->kelurahan?->kecamatan?->nama_kecamatan, 'Status' => $objekPajak->status],
            'Atribut tambahan' => $atribut,
        ]);
    }

    private function stream(string $judul, string $nomor, array $bagian): Response
    {
        $namaFile = preg_replace('/[^A-Za-z0-9._-]+/', '-', $nomor) ?: 'dokumen-pajak';

        return Pdf::loadView('pdf.dokumen', [
            'judul' => $judul,
            'nomor' => $nomor,
            'bagian' => $bagian,
            'tanggalCetak' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4')->stream($namaFile.'.pdf');
    }

    private function pastikanPemilik(?int $wajibPajakId): void
    {
        $user = request()->user();
        abort_unless($user && $user->hasRole('SUPER_ADMIN', 'PETUGAS_PENDAFTARAN', 'WAJIB_PAJAK'), 403);

        if ($user->hasRole('WAJIB_PAJAK')) {
            $wajibPajak = $user->wajibPajak;
            abort_unless($wajibPajak, 403);
            abort_unless($wajibPajakId && (int) $wajibPajak->id === $wajibPajakId, 404);
        }
    }

    private function rupiah(mixed $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}
