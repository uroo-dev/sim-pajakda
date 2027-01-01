<?php

namespace App\Http\Controllers;

use App\Http\Requests\Master\SaveJenisPajakRequest;
use App\Models\JenisPajak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JenisPajakController extends Controller
{
    public function index(Request $request): View
    {
        $query = JenisPajak::query()->orderBy('kode_pajak');

        if ($request->filled('search')) {
            $q = strtolower(trim((string) $request->search));
            $query->where(function ($w) use ($q) {
                $w->whereRaw('LOWER(nama_pajak) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(kode_pajak) LIKE ?', ["%{$q}%"]);
            });
        }

        if ($request->filled('metode')) {
            $query->where('metode_penetapan', $request->metode);
        }

        $jenisPajaks = $query->paginate(15)->withQueryString();

        return view('master.jenis-pajak.index', [
            'jenisPajaks' => $jenisPajaks,
            'filter' => $request->only(['search', 'metode']),
        ]);
    }

    public function create(): View
    {
        return view('master.jenis-pajak.create');
    }

    public function store(SaveJenisPajakRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $jenisPajak = JenisPajak::create([
            'kode_pajak' => $data['kode_pajak'],
            'nama_pajak' => $data['nama_pajak'],
            'metode_penetapan' => $data['metode_penetapan'],
            'dasar_pengenaan' => $data['dasar_pengenaan'],
            'periode' => $data['periode'],
            'status' => true,
            'created_by' => $request->user()->id,
        ]);

        $this->recordAudit('JENIS_PAJAK_CREATE', 'jenis_pajaks', $jenisPajak->id, null, [
            'kode' => $jenisPajak->kode_pajak,
            'nama' => $jenisPajak->nama_pajak,
            'metode' => $jenisPajak->metode_penetapan,
            'periode' => $jenisPajak->periode,
            'channel' => 'web',
        ]);

        return redirect()->route('master.jenis-pajak.index')->with('status', 'Jenis pajak berhasil dibuat.');
    }

    public function edit(JenisPajak $jenisPajak): View
    {
        return view('master.jenis-pajak.edit', ['jenisPajak' => $jenisPajak]);
    }

    public function update(SaveJenisPajakRequest $request, JenisPajak $jenisPajak): RedirectResponse
    {
        $data = $request->validated();

        $sebelum = [
            'kode' => $jenisPajak->kode_pajak,
            'nama' => $jenisPajak->nama_pajak,
            'metode' => $jenisPajak->metode_penetapan,
            'periode' => $jenisPajak->periode,
        ];

        $jenisPajak->update([
            'kode_pajak' => $data['kode_pajak'],
            'nama_pajak' => $data['nama_pajak'],
            'metode_penetapan' => $data['metode_penetapan'],
            'dasar_pengenaan' => $data['dasar_pengenaan'],
            'periode' => $data['periode'],
        ]);

        $sesudah = [
            'kode' => $jenisPajak->kode_pajak,
            'nama' => $jenisPajak->nama_pajak,
            'metode' => $jenisPajak->metode_penetapan,
            'periode' => $jenisPajak->periode,
            'channel' => 'web',
        ];

        $this->recordAudit('JENIS_PAJAK_UPDATE', 'jenis_pajaks', $jenisPajak->id, $sebelum, $sesudah);

        return redirect()->route('master.jenis-pajak.index')->with('status', 'Jenis pajak berhasil diperbarui.');
    }

    public function toggleStatus(JenisPajak $jenisPajak): RedirectResponse
    {
        $sebelum = ['status' => $jenisPajak->status];
        $jenisPajak->update(['status' => ! $jenisPajak->status]);
        $sesudah = ['status' => $jenisPajak->status, 'channel' => 'web'];

        $aktivitas = $jenisPajak->status ? 'JENIS_PAJAK_ACTIVATE' : 'JENIS_PAJAK_DEACTIVATE';
        $this->recordAudit($aktivitas, 'jenis_pajaks', $jenisPajak->id, $sebelum, $sesudah);

        $msg = $jenisPajak->status ? 'Jenis pajak berhasil diaktifkan.' : 'Jenis pajak berhasil dinonaktifkan.';

        return redirect()->route('master.jenis-pajak.index')->with('status', $msg);
    }
}
