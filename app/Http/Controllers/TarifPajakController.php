<?php

namespace App\Http\Controllers;

use App\Http\Requests\Master\SaveTarifPajakRequest;
use App\Models\JenisPajak;
use App\Models\TarifPajak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TarifPajakController extends Controller
{
    public function index(Request $request): View
    {
        $query = TarifPajak::with('jenisPajak')->orderBy('jenis_pajak_id')->orderByDesc('tanggal_mulai');

        if ($request->filled('jenis_pajak_id')) {
            $query->where('jenis_pajak_id', (int) $request->jenis_pajak_id);
        }
        if ($request->filled('status')) {
            $today = today()->toDateString();
            match ($request->status) {
                'AKTIF' => $query->aktif(),
                'AKAN_DATANG' => $query->where('tanggal_mulai', '>', $today),
                'KEDALUWARSA' => $query->whereNotNull('tanggal_akhir')->where('tanggal_akhir', '<', $today),
                default => null,
            };
        }

        $tarifs = $query->paginate(15)->withQueryString();

        return view('master.tarif-pajak.index', [
            'tarifs' => $tarifs,
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
            'filter' => $request->only(['jenis_pajak_id', 'status']),
        ]);
    }

    public function create(): View
    {
        return view('master.tarif-pajak.create', [
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
        ]);
    }

    public function store(SaveTarifPajakRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $tarif = TarifPajak::create([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'jenis_tarif' => $data['jenis_tarif'],
            'tarif' => $data['tarif'],
            'satuan' => $data['satuan'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'],
            'keterangan' => $data['keterangan'],
            'dibuat_oleh' => $request->user()->id,
        ]);

        $this->recordAudit('TARIF_CREATE', 'tarif_pajaks', $tarif->id, null, [
            'jenis_pajak_id' => $tarif->jenis_pajak_id,
            'jenis_tarif' => $tarif->jenis_tarif,
            'tarif' => (float) $tarif->tarif,
            'channel' => 'web',
        ]);

        return redirect()->route('master.tarif-pajak.index')->with('status', 'Tarif pajak berhasil dibuat.');
    }

    public function edit(TarifPajak $tarifPajak): View
    {
        return view('master.tarif-pajak.edit', [
            'tarif' => $tarifPajak,
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
        ]);
    }

    public function update(SaveTarifPajakRequest $request, TarifPajak $tarifPajak): RedirectResponse
    {
        $data = $request->validated();

        $sebelum = [
            'jenis_tarif' => $tarifPajak->jenis_tarif,
            'tarif' => (float) $tarifPajak->tarif,
            'tanggal_mulai' => $tarifPajak->tanggal_mulai?->toDateString(),
            'tanggal_akhir' => $tarifPajak->tanggal_akhir?->toDateString(),
        ];

        $tarifPajak->update([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'jenis_tarif' => $data['jenis_tarif'],
            'tarif' => $data['tarif'],
            'satuan' => $data['satuan'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'],
            'keterangan' => $data['keterangan'],
        ]);

        $sesudah = [
            'jenis_tarif' => $tarifPajak->jenis_tarif,
            'tarif' => (float) $tarifPajak->tarif,
            'tanggal_mulai' => $tarifPajak->tanggal_mulai?->toDateString(),
            'tanggal_akhir' => $tarifPajak->tanggal_akhir?->toDateString(),
            'channel' => 'web',
        ];

        $this->recordAudit('TARIF_UPDATE', 'tarif_pajaks', $tarifPajak->id, $sebelum, $sesudah);

        return redirect()->route('master.tarif-pajak.index')->with('status', 'Tarif pajak berhasil diperbarui.');
    }
}
