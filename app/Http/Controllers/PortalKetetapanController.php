<?php

namespace App\Http\Controllers;

use App\Models\KetetapanPajak;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalKetetapanController extends Controller
{
    public function index(Request $request): View
    {
        $wajibPajak = $request->user()->wajibPajak;
        abort_unless($wajibPajak, 403);

        $records = KetetapanPajak::query()
            ->with(['objekPajak', 'jenisPajak', 'periodePajak'])
            ->where('wajib_pajak_id', $wajibPajak->id)
            ->latest('id')
            ->paginate(15);

        return view('portal.records', [
            'title' => 'Ketetapan Pajak',
            'records' => $records,
            'fields' => ['nomor_ketetapan' => 'Nomor Ketetapan', 'jenis_ketetapan' => 'Jenis', 'total_ketetapan' => 'Total', 'status' => 'Status'],
            'detailRoute' => 'portal.ketetapan.show',
        ]);
    }

    public function show(Request $request, KetetapanPajak $ketetapanPajak): View
    {
        $wajibPajak = $request->user()->wajibPajak;
        abort_unless($wajibPajak, 403);
        abort_unless((int) $ketetapanPajak->wajib_pajak_id === (int) ($wajibPajak->id), 404);
        $ketetapanPajak->load(['objekPajak', 'jenisPajak', 'periodePajak', 'billing']);

        return view('portal.show', [
            'title' => 'Detail Ketetapan',
            'record' => $ketetapanPajak,
            'fields' => ['nomor_ketetapan' => 'Nomor Ketetapan', 'jenis_ketetapan' => 'Jenis Ketetapan', 'dasar_pengenaan' => 'Dasar Pengenaan', 'total_ketetapan' => 'Total', 'status' => 'Status'],
        ]);
    }
}
