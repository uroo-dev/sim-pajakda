<?php

namespace App\Http\Controllers;

use App\Http\Requests\Master\SaveKelurahanRequest;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KelurahanController extends Controller
{
    public function index(Request $request): View
    {
        $query = Kelurahan::with('kecamatan')->orderBy('kecamatan_id')->orderBy('kode_kelurahan');

        if ($request->filled('kecamatan_id')) {
            $query->where('kecamatan_id', (int) $request->kecamatan_id);
        }

        if ($request->filled('search')) {
            $q = strtolower(trim((string) $request->search));
            $query->where(function ($w) use ($q) {
                $w->whereRaw('LOWER(nama_kelurahan) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(kode_kelurahan) LIKE ?', ["%{$q}%"]);
            });
        }

        $kelurahans = $query->paginate(15)->withQueryString();
        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get();

        return view('master.kelurahan.index', [
            'kelurahans' => $kelurahans,
            'kecamatans' => $kecamatans,
            'filter' => $request->only(['kecamatan_id', 'search']),
        ]);
    }

    public function create(): View
    {
        return view('master.kelurahan.create', [
            'kecamatans' => Kecamatan::orderBy('nama_kecamatan')->get(),
        ]);
    }

    public function store(SaveKelurahanRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $validated['kecamatan_id'],
            'kode_kelurahan' => $validated['kode_kelurahan'],
            'nama_kelurahan' => $validated['nama_kelurahan'],
        ]);

        $this->recordAudit('KELURAHAN_CREATE', 'kelurahans', $kelurahan->id, null, [
            'kecamatan_id' => $kelurahan->kecamatan_id,
            'kode' => $kelurahan->kode_kelurahan,
            'nama' => $kelurahan->nama_kelurahan,
            'channel' => 'web',
        ]);

        return redirect()->route('master.kelurahan.index')->with('status', 'Kelurahan berhasil dibuat.');
    }

    public function edit(Kelurahan $kelurahan): View
    {
        return view('master.kelurahan.edit', [
            'kelurahan' => $kelurahan,
            'kecamatans' => Kecamatan::orderBy('nama_kecamatan')->get(),
        ]);
    }

    public function update(SaveKelurahanRequest $request, Kelurahan $kelurahan): RedirectResponse
    {
        $validated = $request->validated();

        $sebelum = [
            'kecamatan_id' => $kelurahan->kecamatan_id,
            'kode' => $kelurahan->kode_kelurahan,
            'nama' => $kelurahan->nama_kelurahan,
        ];

        $kelurahan->update([
            'kecamatan_id' => $validated['kecamatan_id'],
            'kode_kelurahan' => $validated['kode_kelurahan'],
            'nama_kelurahan' => $validated['nama_kelurahan'],
        ]);

        $sesudah = [
            'kecamatan_id' => $kelurahan->kecamatan_id,
            'kode' => $kelurahan->kode_kelurahan,
            'nama' => $kelurahan->nama_kelurahan,
            'channel' => 'web',
        ];

        $this->recordAudit('KELURAHAN_UPDATE', 'kelurahans', $kelurahan->id, $sebelum, $sesudah);

        return redirect()->route('master.kelurahan.index')->with('status', 'Kelurahan berhasil diperbarui.');
    }

    public function destroy(Kelurahan $kelurahan): RedirectResponse
    {
        $inUse = DB::table('wajib_pajaks')->where('kelurahan_id', $kelurahan->id)->exists()
            || DB::table('objek_pajaks')->where('kelurahan_id', $kelurahan->id)->exists();

        if ($inUse) {
            return back()->withErrors(['error' => 'Kelurahan masih digunakan oleh data WP/OP. Tidak dapat dihapus.']);
        }

        $sebelum = [
            'kecamatan_id' => $kelurahan->kecamatan_id,
            'kode' => $kelurahan->kode_kelurahan,
            'nama' => $kelurahan->nama_kelurahan,
        ];

        $kelurahan->delete();

        $this->recordAudit('KELURAHAN_DELETE', 'kelurahans', $kelurahan->id, $sebelum, ['channel' => 'web']);

        return redirect()->route('master.kelurahan.index')->with('status', 'Kelurahan berhasil dihapus.');
    }
}
