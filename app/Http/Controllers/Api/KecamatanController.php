<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SaveKecamatanRequest;
use App\Models\Kecamatan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KecamatanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Kecamatan::withCount('kelurahans')->orderBy('kode_kecamatan');

        if ($request->filled('search')) {
            $q = strtolower(trim((string) $request->search));
            $query->where(function ($w) use ($q) {
                $w->whereRaw('LOWER(nama_kecamatan) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(kode_kecamatan) LIKE ?', ["%{$q}%"]);
            });
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = min(max($perPage, 1), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => collect($data->items())->map(fn ($k) => $this->format($k))->all(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ]);
    }

    public function show(Kecamatan $kecamatan): JsonResponse
    {
        $kecamatan->loadCount('kelurahans');

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->format($kecamatan),
        ]);
    }

    public function store(SaveKecamatanRequest $request): JsonResponse
    {
        $data = $request->validated();

        $kecamatan = Kecamatan::create([
            'kode_kecamatan' => $data['kode_kecamatan'],
            'nama_kecamatan' => $data['nama_kecamatan'],
        ]);

        $this->recordAudit('KECAMATAN_CREATE', 'kecamatans', $kecamatan->id, null, [
            'kode' => $kecamatan->kode_kecamatan,
            'nama' => $kecamatan->nama_kecamatan,
        ]);

        $kecamatan->refresh()->loadCount('kelurahans');

        return response()->json([
            'success' => true,
            'message' => 'Kecamatan berhasil dibuat.',
            'data' => $this->format($kecamatan),
        ], 201);
    }

    public function update(SaveKecamatanRequest $request, Kecamatan $kecamatan): JsonResponse
    {
        $data = $request->validated();

        $sebelum = [
            'kode' => $kecamatan->kode_kecamatan,
            'nama' => $kecamatan->nama_kecamatan,
        ];

        $kecamatan->update([
            'kode_kecamatan' => $data['kode_kecamatan'],
            'nama_kecamatan' => $data['nama_kecamatan'],
        ]);

        $sesudah = [
            'kode' => $kecamatan->kode_kecamatan,
            'nama' => $kecamatan->nama_kecamatan,
        ];

        $this->recordAudit('KECAMATAN_UPDATE', 'kecamatans', $kecamatan->id, $sebelum, $sesudah);

        $kecamatan->refresh()->loadCount('kelurahans');

        return response()->json([
            'success' => true,
            'message' => 'Kecamatan berhasil diperbarui.',
            'data' => $this->format($kecamatan),
        ]);
    }

    public function destroy(Kecamatan $kecamatan): JsonResponse
    {
        if ($kecamatan->kelurahans()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kecamatan masih memiliki kelurahan. Hapus kelurahan terlebih dahulu.',
            ], 422);
        }

        $sebelum = [
            'kode' => $kecamatan->kode_kecamatan,
            'nama' => $kecamatan->nama_kecamatan,
        ];

        $kecamatan->delete();

        $this->recordAudit('KECAMATAN_DELETE', 'kecamatans', $kecamatan->id, $sebelum, null);

        return response()->json([
            'success' => true,
            'message' => 'Kecamatan berhasil dihapus.',
        ]);
    }

    private function format(Kecamatan $k): array
    {
        return [
            'id' => $k->id,
            'kode_kecamatan' => $k->kode_kecamatan,
            'nama_kecamatan' => $k->nama_kecamatan,
            'jumlah_kelurahan' => $k->kelurahans_count ?? 0,
        ];
    }
}
