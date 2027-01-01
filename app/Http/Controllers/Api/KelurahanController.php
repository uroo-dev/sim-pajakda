<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SaveKelurahanRequest;
use App\Models\Kelurahan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KelurahanController extends Controller
{
    public function index(Request $request): JsonResponse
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

    public function show(Kelurahan $kelurahan): JsonResponse
    {
        $kelurahan->load('kecamatan');

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->format($kelurahan),
        ]);
    }

    public function store(SaveKelurahanRequest $request): JsonResponse
    {
        $data = $request->validated();

        $kelurahan = Kelurahan::create([
            'kecamatan_id' => $data['kecamatan_id'],
            'kode_kelurahan' => $data['kode_kelurahan'],
            'nama_kelurahan' => $data['nama_kelurahan'],
        ]);

        $this->recordAudit('KELURAHAN_CREATE', 'kelurahans', $kelurahan->id, null, [
            'kecamatan_id' => $kelurahan->kecamatan_id,
            'kode' => $kelurahan->kode_kelurahan,
            'nama' => $kelurahan->nama_kelurahan,
        ]);

        $kelurahan->refresh()->load('kecamatan');

        return response()->json([
            'success' => true,
            'message' => 'Kelurahan berhasil dibuat.',
            'data' => $this->format($kelurahan),
        ], 201);
    }

    public function update(SaveKelurahanRequest $request, Kelurahan $kelurahan): JsonResponse
    {
        $data = $request->validated();

        $sebelum = [
            'kecamatan_id' => $kelurahan->kecamatan_id,
            'kode' => $kelurahan->kode_kelurahan,
            'nama' => $kelurahan->nama_kelurahan,
        ];

        $kelurahan->update([
            'kecamatan_id' => $data['kecamatan_id'],
            'kode_kelurahan' => $data['kode_kelurahan'],
            'nama_kelurahan' => $data['nama_kelurahan'],
        ]);

        $sesudah = [
            'kecamatan_id' => $kelurahan->kecamatan_id,
            'kode' => $kelurahan->kode_kelurahan,
            'nama' => $kelurahan->nama_kelurahan,
        ];

        $this->recordAudit('KELURAHAN_UPDATE', 'kelurahans', $kelurahan->id, $sebelum, $sesudah);

        $kelurahan->refresh()->load('kecamatan');

        return response()->json([
            'success' => true,
            'message' => 'Kelurahan berhasil diperbarui.',
            'data' => $this->format($kelurahan),
        ]);
    }

    public function destroy(Kelurahan $kelurahan): JsonResponse
    {
        // Safety: cek referensi di tabel WP/OP (kalau tabel sudah ada & terpakai)
        $inUse = DB::table('wajib_pajaks')->where('kelurahan_id', $kelurahan->id)->exists()
            || DB::table('objek_pajaks')->where('kelurahan_id', $kelurahan->id)->exists();

        if ($inUse) {
            return response()->json([
                'success' => false,
                'message' => 'Kelurahan masih digunakan oleh data WP/OP. Tidak dapat dihapus.',
            ], 422);
        }

        $sebelum = [
            'kecamatan_id' => $kelurahan->kecamatan_id,
            'kode' => $kelurahan->kode_kelurahan,
            'nama' => $kelurahan->nama_kelurahan,
        ];

        $kelurahan->delete();

        $this->recordAudit('KELURAHAN_DELETE', 'kelurahans', $kelurahan->id, $sebelum, null);

        return response()->json([
            'success' => true,
            'message' => 'Kelurahan berhasil dihapus.',
        ]);
    }

    private function format(Kelurahan $k): array
    {
        return [
            'id' => $k->id,
            'kecamatan_id' => $k->kecamatan_id,
            'kecamatan' => $k->kecamatan ? [
                'id' => $k->kecamatan->id,
                'kode' => $k->kecamatan->kode_kecamatan,
                'nama' => $k->kecamatan->nama_kecamatan,
            ] : null,
            'kode_kelurahan' => $k->kode_kelurahan,
            'nama_kelurahan' => $k->nama_kelurahan,
        ];
    }
}
