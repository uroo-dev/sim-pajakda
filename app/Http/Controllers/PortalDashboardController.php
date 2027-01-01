<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\KetetapanPajak;
use App\Models\ObjekPajak;
use App\Models\Pembayaran;
use App\Models\Sptpd;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $wajibPajakId = (int) ($request->user()->wajibPajak?->id ?? 0);

        return view('portal.dashboard', [
            'objekAktif' => ObjekPajak::query()->where('wajib_pajak_id', $wajibPajakId)->where('status', 'AKTIF')->count(),
            'sptpdCount' => Sptpd::query()->where('wajib_pajak_id', $wajibPajakId)->count(),
            'tagihanBelumBayar' => Billing::query()->where('wajib_pajak_id', $wajibPajakId)->where('status', 'BELUM_BAYAR')->count(),
            'pembayaranCount' => Pembayaran::query()->whereHas('billing', fn ($query) => $query->where('wajib_pajak_id', $wajibPajakId))->where('status', 'BERHASIL')->count(),
            'ketetapanCount' => KetetapanPajak::query()->where('wajib_pajak_id', $wajibPajakId)->count(),
        ]);
    }
}
