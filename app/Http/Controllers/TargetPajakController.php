<?php

namespace App\Http\Controllers;

use App\Http\Requests\Master\SaveTargetPajakRequest;
use App\Models\JenisPajak;
use App\Models\TargetPajak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TargetPajakController extends Controller
{
    public function index(Request $request): View
    {
        $query = TargetPajak::with('jenisPajak')->orderBy('jenis_pajak_id')->orderBy('kode_periode');

        if ($request->filled('jenis_pajak_id')) {
            $query->where('jenis_pajak_id', (int) $request->jenis_pajak_id);
        }
        if ($request->filled('tahun')) {
            $query->where('kode_periode', 'like', $request->tahun.'%');
        }
        if ($request->filled('jenis_periode')) {
            if ($request->jenis_periode === 'TAHUNAN') {
                $query->whereRaw('LENGTH(kode_periode) = 4');
            } elseif ($request->jenis_periode === 'BULANAN') {
                $query->whereRaw('LENGTH(kode_periode) = 7');
            }
        }

        $targets = $query->paginate(15)->withQueryString();

        return view('master.target-pajak.index', [
            'targets' => $targets,
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
            'filter' => $request->only(['jenis_pajak_id', 'tahun', 'jenis_periode']),
            'tahunList' => TargetPajak::selectRaw('DISTINCT LEFT(kode_periode, 4) as tahun')
                ->orderByDesc('tahun')->pluck('tahun'),
        ]);
    }

    public function create(): View
    {
        return view('master.target-pajak.create', [
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
        ]);
    }

    public function store(SaveTargetPajakRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $target = TargetPajak::create([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'kode_periode' => $data['kode_periode'],
            'target' => $data['target'],
            'dibuat_oleh' => $request->user()->id,
        ]);

        $this->recordAudit('TARGET_CREATE', 'target_pajaks', $target->id, null, [
            'jenis_pajak_id' => $target->jenis_pajak_id,
            'kode_periode' => $target->kode_periode,
            'target' => (float) $target->target,
            'channel' => 'web',
        ]);

        return redirect()->route('master.target-pajak.index')->with('status', 'Target pajak berhasil dibuat.');
    }

    public function edit(TargetPajak $targetPajak): View
    {
        return view('master.target-pajak.edit', [
            'target' => $targetPajak,
            'jenisPajaks' => JenisPajak::orderBy('kode_pajak')->get(),
        ]);
    }

    public function update(SaveTargetPajakRequest $request, TargetPajak $targetPajak): RedirectResponse
    {
        $data = $request->validated();

        $sebelum = [
            'jenis_pajak_id' => $targetPajak->jenis_pajak_id,
            'kode_periode' => $targetPajak->kode_periode,
            'target' => (float) $targetPajak->target,
        ];

        $targetPajak->update([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'kode_periode' => $data['kode_periode'],
            'target' => $data['target'],
        ]);

        $this->recordAudit('TARGET_UPDATE', 'target_pajaks', $targetPajak->id, $sebelum, [
            'jenis_pajak_id' => $targetPajak->jenis_pajak_id,
            'kode_periode' => $targetPajak->kode_periode,
            'target' => (float) $targetPajak->target,
            'channel' => 'web',
        ]);

        return redirect()->route('master.target-pajak.index')->with('status', 'Target pajak berhasil diperbarui.');
    }

    public function destroy(TargetPajak $targetPajak): RedirectResponse
    {
        $sebelum = [
            'jenis_pajak_id' => $targetPajak->jenis_pajak_id,
            'kode_periode' => $targetPajak->kode_periode,
            'target' => (float) $targetPajak->target,
        ];

        $targetPajak->delete();

        $this->recordAudit('TARGET_DELETE', 'target_pajaks', $targetPajak->id, $sebelum, ['channel' => 'web']);

        return redirect()->route('master.target-pajak.index')->with('status', 'Target pajak berhasil dihapus.');
    }
}
