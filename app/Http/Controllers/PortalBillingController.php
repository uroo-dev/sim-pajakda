<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalBillingController extends Controller
{
    public function index(Request $request): View
    {
        $wajibPajak = $request->user()->wajibPajak;
        abort_unless($wajibPajak, 403);

        $records = Billing::query()
            ->with(['objekPajak', 'sptpd', 'ketetapanPajak'])
            ->where('wajib_pajak_id', $wajibPajak->id)
            ->latest('id')
            ->paginate(15);

        return view('portal.records', [
            'title' => 'Billing Saya',
            'records' => $records,
            'fields' => ['kode_billing' => 'Kode Billing', 'jumlah_total' => 'Total', 'tanggal_jatuh_tempo' => 'Jatuh Tempo', 'status' => 'Status'],
            'detailRoute' => 'portal.billing.show',
        ]);
    }

    public function show(Request $request, Billing $billing): View
    {
        $wajibPajak = $request->user()->wajibPajak;
        abort_unless($wajibPajak, 403);
        abort_unless((int) $billing->wajib_pajak_id === (int) ($wajibPajak->id), 404);
        $billing->load(['objekPajak', 'sptpd', 'ketetapanPajak', 'pembayarans']);

        return view('portal.show', [
            'title' => 'Detail Billing',
            'record' => $billing,
            'fields' => ['kode_billing' => 'Kode Billing', 'jumlah_pokok' => 'Pokok', 'jumlah_denda' => 'Denda', 'jumlah_total' => 'Total', 'tanggal_jatuh_tempo' => 'Jatuh Tempo', 'status' => 'Status'],
        ]);
    }
}
