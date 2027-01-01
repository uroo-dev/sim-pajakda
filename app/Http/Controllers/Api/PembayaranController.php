<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Billing;
use App\Models\Pembayaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PembayaranController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Pembayaran::with(['billing.wajibPajak', 'metodePembayaran', 'kasir'])
            ->orderByDesc('tanggal_bayar');

        if ($request->filled('tanggal_dari')) {
            $query->whereDate('tanggal_bayar', '>=', $request->tanggal_dari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal_bayar', '<=', $request->tanggal_sampai);
        }
        if ($request->filled('metode_pembayaran_id')) {
            $query->where('metode_pembayaran_id', (int) $request->metode_pembayaran_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $user = $request->user();
        if ($user->hasRole('WAJIB_PAJAK')) {
            $wajibPajak = $user->wajibPajak;
            abort_unless($wajibPajak, 403);
            $query->whereHas('billing', fn ($billing) => $billing->where('wajib_pajak_id', $wajibPajak->id));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => collect($data->items())->map(fn (Pembayaran $p) => $this->format($p))->all(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ]);
    }

    public function show(Pembayaran $pembayaran): JsonResponse
    {
        $user = request()->user();
        if ($user->hasRole('WAJIB_PAJAK')) {
            $wajibPajak = $user->wajibPajak;
            abort_unless($wajibPajak, 403);
            if ((int) $pembayaran->billing?->wajib_pajak_id !== (int) $wajibPajak->id) {
                return response()->json(['success' => false, 'message' => 'Pembayaran tidak ditemukan.'], 404);
            }
        }
        $pembayaran->load(['billing.wajibPajak', 'billing.objekPajak.jenisPajak', 'metodePembayaran', 'kasir']);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->format($pembayaran),
        ]);
    }

    private function format(Pembayaran $pembayaran): array
    {
        return [
            'id' => $pembayaran->id,
            'billing_id' => $pembayaran->billing_id,
            'metode_pembayaran_id' => $pembayaran->metode_pembayaran_id,
            'kasir_id' => $pembayaran->kasir_id,
            'nomor_transaksi' => $pembayaran->nomor_transaksi,
            'nomor_sts' => $pembayaran->nomor_sts,
            'jumlah_pokok' => (float) $pembayaran->jumlah_pokok,
            'jumlah_denda' => (float) $pembayaran->jumlah_denda,
            'jumlah_bayar' => (float) $pembayaran->jumlah_bayar,
            'referensi_transaksi' => $pembayaran->referensi_transaksi,
            'tanggal_bayar' => $pembayaran->tanggal_bayar?->toIso8601String(),
            'status' => $pembayaran->status,
            'billing' => $pembayaran->billing ? $this->formatBilling($pembayaran->billing) : null,
            'metode_pembayaran' => $pembayaran->metodePembayaran ? [
                'id' => $pembayaran->metodePembayaran->id,
                'kode_metode' => $pembayaran->metodePembayaran->kode_metode,
                'nama_metode' => $pembayaran->metodePembayaran->nama_metode,
            ] : null,
            'kasir' => $pembayaran->kasir ? [
                'id' => $pembayaran->kasir->id,
                'name' => $pembayaran->kasir->name,
                'email' => $pembayaran->kasir->email,
            ] : null,
        ];
    }

    private function formatBilling(Billing $billing): array
    {
        return [
            'id' => $billing->id,
            'kode_billing' => $billing->kode_billing,
            'wajib_pajak_id' => $billing->wajib_pajak_id,
            'objek_pajak_id' => $billing->objek_pajak_id,
            'jumlah_pokok' => (float) $billing->jumlah_pokok,
            'jumlah_denda' => (float) $billing->jumlah_denda,
            'jumlah_total' => (float) $billing->jumlah_total,
            'tanggal_jatuh_tempo' => $billing->tanggal_jatuh_tempo?->toDateString(),
            'status' => $billing->status,
            'wajib_pajak' => $billing->wajibPajak ? [
                'id' => $billing->wajibPajak->id,
                'npwpd' => $billing->wajibPajak->npwpd,
                'nama_wp' => $billing->wajibPajak->nama_wp,
            ] : null,
        ];
    }
}
