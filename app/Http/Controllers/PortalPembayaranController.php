<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalPembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $wajibPajak = $request->user()->wajibPajak;
        abort_unless($wajibPajak, 403);

        $records = Pembayaran::query()
            ->with(['billing', 'metodePembayaran'])
            ->whereHas('billing', fn ($query) => $query->where('wajib_pajak_id', $wajibPajak->id))
            ->latest('id')
            ->paginate(15);

        return view('portal.records', [
            'title' => 'Riwayat Pembayaran',
            'records' => $records,
            'fields' => ['nomor_sts' => 'Nomor Bukti', 'nomor_transaksi' => 'Nomor Transaksi', 'jumlah_bayar' => 'Jumlah Bayar', 'tanggal_bayar' => 'Tanggal Bayar', 'status' => 'Status'],
            'detailRoute' => 'portal.pembayaran.show',
        ]);
    }

    public function show(Request $request, Pembayaran $pembayaran): View
    {
        $wajibPajak = $request->user()->wajibPajak;
        abort_unless($wajibPajak, 403);
        abort_unless((int) $pembayaran->billing?->wajib_pajak_id === (int) ($wajibPajak->id), 404);
        $pembayaran->load(['billing', 'metodePembayaran']);

        return view('portal.show', [
            'title' => 'Bukti Pembayaran',
            'record' => $pembayaran,
            'fields' => ['nomor_sts' => 'Nomor Bukti', 'nomor_transaksi' => 'Nomor Transaksi', 'jumlah_bayar' => 'Jumlah Bayar', 'tanggal_bayar' => 'Tanggal Bayar', 'status' => 'Status'],
        ]);
    }
}
