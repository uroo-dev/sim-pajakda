<?php

namespace App\Http\Controllers;

use App\Http\Requests\Master\SaveAturanDendaRequest;
use App\Models\AturanDenda;
use App\Models\JenisPajak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AturanDendaController extends Controller
{
    public function index(Request $request): View
    {
        $query = AturanDenda::with('jenisPajak')->orderBy('jenis_pajak_id')->orderByDesc('tanggal_mulai');
        if ($request->filled('jenis_pajak_id')) {
            $query->where('jenis_pajak_id', (int) $request->jenis_pajak_id);
        }

        $aturans = $query->paginate(15)->withQueryString();

        return view('master.aturan-denda.index', [
            'aturans' => $aturans,
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
            'filter' => $request->only(['jenis_pajak_id']),
        ]);
    }

    public function create(): View
    {
        return view('master.aturan-denda.create', [
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
        ]);
    }

    public function store(SaveAturanDendaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $aturan = AturanDenda::create([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'persentase_per_bulan' => $data['persentase_per_bulan'],
            'batas_maksimal_persentase' => $data['batas_maksimal_persentase'],
            'batas_maksimal_nominal' => $data['batas_maksimal_nominal'],
            'masa_tenggang_hari' => $data['masa_tenggang_hari'] ?? 0,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'],
            'dibuat_oleh' => $request->user()->id,
        ]);

        $this->recordAudit('ATURAN_DENDA_CREATE', 'aturan_dendas', $aturan->id, null, [
            'jenis_pajak_id' => $aturan->jenis_pajak_id,
            'persentase' => (float) $aturan->persentase_per_bulan,
            'channel' => 'web',
        ]);

        return redirect()->route('master.aturan-denda.index')->with('status', 'Aturan denda berhasil dibuat.');
    }

    public function edit(AturanDenda $aturanDenda): View
    {
        return view('master.aturan-denda.edit', [
            'aturan' => $aturanDenda,
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
        ]);
    }

    public function update(SaveAturanDendaRequest $request, AturanDenda $aturanDenda): RedirectResponse
    {
        $data = $request->validated();

        $sebelum = ['persentase' => (float) $aturanDenda->persentase_per_bulan];

        $aturanDenda->update([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'persentase_per_bulan' => $data['persentase_per_bulan'],
            'batas_maksimal_persentase' => $data['batas_maksimal_persentase'],
            'batas_maksimal_nominal' => $data['batas_maksimal_nominal'],
            'masa_tenggang_hari' => $data['masa_tenggang_hari'] ?? 0,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'],
        ]);
        $aturanDenda->refresh();

        $this->recordAudit('ATURAN_DENDA_UPDATE', 'aturan_dendas', $aturanDenda->id, $sebelum, [
            'persentase' => (float) $aturanDenda->persentase_per_bulan,
            'channel' => 'web',
        ]);

        return redirect()->route('master.aturan-denda.index')->with('status', 'Aturan denda berhasil diperbarui.');
    }
}
