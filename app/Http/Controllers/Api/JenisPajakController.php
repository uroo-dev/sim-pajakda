<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SaveJenisPajakRequest;
use App\Models\JenisPajak;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JenisPajakController extends Controller
{
    public function index(Request $request): JsonResponse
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

        if ($request->filled('status')) {
            $query->where('status', filter_var($request->status, FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = min(max($perPage, 1), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => collect($data->items())->map(fn ($j) => $this->format($j))->all(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ]);
    }

    public function show(JenisPajak $jenisPajak): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->format($jenisPajak),
        ]);
    }

    public function store(SaveJenisPajakRequest $request): JsonResponse
    {
        $data = $request->validated();

        $jenisPajak = JenisPajak::create([
            'kode_pajak' => $data['kode_pajak'],
            'nama_pajak' => $data['nama_pajak'],
            'metode_penetapan' => $data['metode_penetapan'] ?? null,
            'dasar_pengenaan' => $data['dasar_pengenaan'] ?? null,
            'periode' => $data['periode'],
            'status' => true,
            'created_by' => $request->user()->id,
        ]);

        $this->recordAudit('JENIS_PAJAK_CREATE', 'jenis_pajaks', $jenisPajak->id, null, [
            'kode' => $jenisPajak->kode_pajak,
            'nama' => $jenisPajak->nama_pajak,
            'metode' => $jenisPajak->metode_penetapan,
            'periode' => $jenisPajak->periode,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Jenis pajak berhasil dibuat.',
            'data' => $this->format($jenisPajak),
        ], 201);
    }

    public function update(SaveJenisPajakRequest $request, JenisPajak $jenisPajak): JsonResponse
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
            'metode_penetapan' => $data['metode_penetapan'] ?? null,
            'dasar_pengenaan' => $data['dasar_pengenaan'] ?? null,
            'periode' => $data['periode'],
        ]);

        $sesudah = [
            'kode' => $jenisPajak->kode_pajak,
            'nama' => $jenisPajak->nama_pajak,
            'metode' => $jenisPajak->metode_penetapan,
            'periode' => $jenisPajak->periode,
        ];

        $this->recordAudit('JENIS_PAJAK_UPDATE', 'jenis_pajaks', $jenisPajak->id, $sebelum, $sesudah);

        return response()->json([
            'success' => true,
            'message' => 'Jenis pajak berhasil diperbarui.',
            'data' => $this->format($jenisPajak),
        ]);
    }

    public function toggleStatus(JenisPajak $jenisPajak): JsonResponse
    {
        $sebelum = ['status' => $jenisPajak->status];
        $jenisPajak->update(['status' => ! $jenisPajak->status]);
        $sesudah = ['status' => $jenisPajak->status];

        $aktivitas = $jenisPajak->status ? 'JENIS_PAJAK_ACTIVATE' : 'JENIS_PAJAK_DEACTIVATE';
        $this->recordAudit($aktivitas, 'jenis_pajaks', $jenisPajak->id, $sebelum, $sesudah);

        return response()->json([
            'success' => true,
            'message' => 'Status jenis pajak berhasil diubah menjadi '.($jenisPajak->status ? 'AKTIF' : 'NONAKTIF').'.',
            'data' => $this->format($jenisPajak),
        ]);
    }

    private function format(JenisPajak $j): array
    {
        return [
            'id' => $j->id,
            'kode_pajak' => $j->kode_pajak,
            'nama_pajak' => $j->nama_pajak,
            'metode_penetapan' => $j->metode_penetapan,
            'dasar_pengenaan' => $j->dasar_pengenaan,
            'periode' => $j->periode,
            'status' => $j->status,
            'status_label' => $j->status ? 'AKTIF' : 'NONAKTIF',
        ];
    }
}
