<?php

namespace App\Http\Controllers;

use App\Http\Requests\Master\SaveKecamatanRequest;
use App\Models\Kecamatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KecamatanController extends Controller
{
    public function index(Request $request): View
    {
        $query = Kecamatan::withCount('kelurahans')->orderBy('kode_kecamatan');

        if ($request->filled('search')) {
            $q = strtolower(trim((string) $request->search));
            $query->where(function ($w) use ($q) {
                $w->whereRaw('LOWER(nama_kecamatan) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(kode_kecamatan) LIKE ?', ["%{$q}%"]);
            });
        }

        $kecamatans = $query->paginate(15)->withQueryString();

        return view('master.kecamatan.index', [
            'kecamatans' => $kecamatans,
            'search' => $request->search,
        ]);
    }

    public function create(): View
    {
        return view('master.kecamatan.create');
    }

    public function store(SaveKecamatanRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => $validated['kode_kecamatan'],
            'nama_kecamatan' => $validated['nama_kecamatan'],
        ]);

        $this->recordAudit('KECAMATAN_CREATE', 'kecamatans', $kecamatan->id, null, [
            'kode' => $kecamatan->kode_kecamatan,
            'nama' => $kecamatan->nama_kecamatan,
            'channel' => 'web',
        ]);

        return redirect()->route('master.kecamatan.index')->with('status', 'Kecamatan berhasil dibuat.');
    }

    public function edit(Kecamatan $kecamatan): View
    {
        return view('master.kecamatan.edit', ['kecamatan' => $kecamatan]);
    }

    public function update(SaveKecamatanRequest $request, Kecamatan $kecamatan): RedirectResponse
    {
        $validated = $request->validated();

        $sebelum = ['kode' => $kecamatan->kode_kecamatan, 'nama' => $kecamatan->nama_kecamatan];

        $kecamatan->update([
            'kode_kecamatan' => $validated['kode_kecamatan'],
            'nama_kecamatan' => $validated['nama_kecamatan'],
        ]);

        $sesudah = ['kode' => $kecamatan->kode_kecamatan, 'nama' => $kecamatan->nama_kecamatan, 'channel' => 'web'];

        $this->recordAudit('KECAMATAN_UPDATE', 'kecamatans', $kecamatan->id, $sebelum, $sesudah);

        return redirect()->route('master.kecamatan.index')->with('status', 'Kecamatan berhasil diperbarui.');
    }

    public function destroy(Kecamatan $kecamatan): RedirectResponse
    {
        if ($kecamatan->kelurahans()->exists()) {
            return back()->withErrors(['error' => 'Kecamatan masih memiliki kelurahan. Hapus kelurahan terlebih dahulu.']);
        }

        $sebelum = ['kode' => $kecamatan->kode_kecamatan, 'nama' => $kecamatan->nama_kecamatan];

        $kecamatan->delete();

        $this->recordAudit('KECAMATAN_DELETE', 'kecamatans', $kecamatan->id, $sebelum, ['channel' => 'web']);

        return redirect()->route('master.kecamatan.index')->with('status', 'Kecamatan berhasil dihapus.');
    }
}
