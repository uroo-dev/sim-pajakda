<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\JenisPajak;
use App\Models\KetetapanPajak;
use App\Models\ObjekPajak;
use App\Models\Pembayaran;
use App\Models\Sptpd;
use App\Models\WajibPajak;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        if ($request->user()->hasRole('WAJIB_PAJAK')) {
            $wajibPajakId = (int) ($request->user()->wajibPajak?->id ?? 0);

            return view('portal.dashboard', [
                'objekAktif' => ObjekPajak::query()->where('wajib_pajak_id', $wajibPajakId)->where('status', 'AKTIF')->count(),
                'sptpdCount' => Sptpd::query()->where('wajib_pajak_id', $wajibPajakId)->count(),
                'tagihanBelumBayar' => Billing::query()->where('wajib_pajak_id', $wajibPajakId)->where('status', 'BELUM_BAYAR')->count(),
                'pembayaranCount' => Pembayaran::query()->whereHas('billing', fn ($query) => $query->where('wajib_pajak_id', $wajibPajakId))->where('status', 'BERHASIL')->count(),
                'ketetapanCount' => KetetapanPajak::query()->where('wajib_pajak_id', $wajibPajakId)->count(),
            ]);
        }

        return view('dashboard', [
            'totalWp' => WajibPajak::query()->where('status', 'AKTIF')->count(),
            'totalOp' => ObjekPajak::query()->where('status', 'AKTIF')->count(),
            'tagihanBelumBayar' => Billing::query()->where('status', 'BELUM_BAYAR')->count(),
            'jenisPajaks' => JenisPajak::query()->where('status', true)->orderBy('nama_pajak')->get(),
        ]);
    }
}
