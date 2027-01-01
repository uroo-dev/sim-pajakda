<?php

namespace App\Http\Controllers;

use App\Models\ObjekPajak;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalObjekPajakController extends Controller
{
    public function index(Request $request): View
    {
        $wajibPajak = $request->user()->wajibPajak;
        abort_unless($wajibPajak, 403);

        $objekPajaks = ObjekPajak::query()
            ->with(['jenisPajak', 'kelurahan.kecamatan'])
            ->where('wajib_pajak_id', $wajibPajak->id)
            ->latest('id')
            ->paginate(15);

        return view('portal.records', [
            'title' => 'Objek Pajak Saya',
            'records' => $objekPajaks,
            'fields' => ['nopd' => 'NOPD', 'nama_objek' => 'Nama Objek', 'status' => 'Status'],
            'detailRoute' => 'portal.objek-pajak.show',
        ]);
    }

    public function show(Request $request, ObjekPajak $objekPajak): View
    {
        $wajibPajak = $request->user()->wajibPajak;
        abort_unless($wajibPajak, 403);
        abort_unless((int) $objekPajak->wajib_pajak_id === (int) ($wajibPajak->id), 404);
        $objekPajak->load(['jenisPajak', 'kelurahan.kecamatan']);

        return view('portal.show', [
            'title' => 'Detail Objek Pajak',
            'record' => $objekPajak,
            'fields' => ['nopd' => 'NOPD', 'nama_objek' => 'Nama Objek', 'alamat_objek' => 'Alamat', 'status' => 'Status'],
        ]);
    }
}
