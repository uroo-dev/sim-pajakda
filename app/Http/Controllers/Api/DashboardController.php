<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Billing;
use App\Models\ObjekPajak;
use App\Models\Pembayaran;
use App\Models\Sptpd;
use App\Models\WajibPajak;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->hasRole('WAJIB_PAJAK')) {
            $wajibPajakId = (int) ($user->wajibPajak?->id ?? 0);
            $data = [
                'objek_aktif' => ObjekPajak::query()->where('wajib_pajak_id', $wajibPajakId)->where('status', 'AKTIF')->count(),
                'sptpd_dilaporkan' => Sptpd::query()->where('wajib_pajak_id', $wajibPajakId)->count(),
                'billing_belum_bayar' => Billing::query()->where('wajib_pajak_id', $wajibPajakId)->where('status', 'BELUM_BAYAR')->count(),
                'pembayaran_berhasil' => Pembayaran::query()->whereHas('billing', fn ($query) => $query->where('wajib_pajak_id', $wajibPajakId))->where('status', 'BERHASIL')->count(),
            ];
        } else {
            $data = [
                'wajib_pajak_aktif' => WajibPajak::query()->where('status', 'AKTIF')->count(),
                'objek_pajak_aktif' => ObjekPajak::query()->where('status', 'AKTIF')->count(),
                'billing_belum_bayar' => Billing::query()->where('status', 'BELUM_BAYAR')->count(),
            ];
        }

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $data]);
    }
}
