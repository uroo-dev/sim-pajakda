<?php

namespace App\Http\Controllers;

use App\Http\Requests\Master\SaveAturanJatuhTempoRequest;
use App\Models\AturanJatuhTempo;
use App\Models\JenisPajak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AturanJatuhTempoController extends Controller
{
    public function index(Request $request): View
    {
        $query = AturanJatuhTempo::with('jenisPajak')->orderBy('jenis_pajak_id')->orderByDesc('tanggal_mulai');
        if ($request->filled('jenis_pajak_id')) {
            $query->where('jenis_pajak_id', (int) $request->jenis_pajak_id);
        }
        if ($request->filled('tipe_aturan')) {
            $query->where('tipe_aturan', strtoupper((string) $request->tipe_aturan));
        }

        $aturans = $query->paginate(15)->withQueryString();

        return view('master.aturan-jatuh-tempo.index', [
            'aturans' => $aturans,
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
            'filter' => $request->only(['jenis_pajak_id', 'tipe_aturan']),
        ]);
    }

    public function create(): View
    {
        return view('master.aturan-jatuh-tempo.create', [
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
        ]);
    }

    public function store(SaveAturanJatuhTempoRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $aturan = AturanJatuhTempo::create([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'tipe_aturan' => $data['tipe_aturan'],
            'jumlah_hari' => $data['jumlah_hari'],
            'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'],
            'pergeseran_bulan' => $data['pergeseran_bulan'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'],
            'dibuat_oleh' => $request->user()->id,
        ]);

        $this->recordAudit('ATURAN_JATUH_TEMPO_CREATE', 'aturan_jatuh_tempos', $aturan->id, null, [
            'jenis_pajak_id' => $aturan->jenis_pajak_id,
            'tipe' => $aturan->tipe_aturan,
            'channel' => 'web',
        ]);

        return redirect()->route('master.aturan-jatuh-tempo.index')->with('status', 'Aturan jatuh tempo berhasil dibuat.');
    }

    public function edit(AturanJatuhTempo $aturanJatuhTempo): View
    {
        return view('master.aturan-jatuh-tempo.edit', [
            'aturan' => $aturanJatuhTempo,
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
        ]);
    }

    public function update(SaveAturanJatuhTempoRequest $request, AturanJatuhTempo $aturanJatuhTempo): RedirectResponse
    {
        $data = $request->validated();

        $sebelum = ['tipe' => $aturanJatuhTempo->tipe_aturan, 'deskripsi' => $aturanJatuhTempo->deskripsi_aturan];

        $aturanJatuhTempo->update([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'tipe_aturan' => $data['tipe_aturan'],
            'jumlah_hari' => $data['jumlah_hari'],
            'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'],
            'pergeseran_bulan' => $data['pergeseran_bulan'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'],
        ]);
        $aturanJatuhTempo->refresh();

        $this->recordAudit('ATURAN_JATUH_TEMPO_UPDATE', 'aturan_jatuh_tempos', $aturanJatuhTempo->id, $sebelum, [
            'tipe' => $aturanJatuhTempo->tipe_aturan,
            'deskripsi' => $aturanJatuhTempo->deskripsi_aturan,
            'channel' => 'web',
        ]);

        return redirect()->route('master.aturan-jatuh-tempo.index')->with('status', 'Aturan jatuh tempo berhasil diperbarui.');
    }
}
