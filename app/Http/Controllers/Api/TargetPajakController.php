<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SaveTargetPajakRequest;
use App\Models\TargetPajak;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TargetPajakController extends Controller
{
    public function index(Request $request): JsonResponse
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

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => collect($data->items())->map(fn ($t) => $this->format($t))->all(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ]);
    }

    public function show(TargetPajak $targetPajak): JsonResponse
    {
        $targetPajak->load('jenisPajak');

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->format($targetPajak),
        ]);
    }

    public function store(SaveTargetPajakRequest $request): JsonResponse
    {
        $data = $request->validated();

        $target = TargetPajak::create([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'kode_periode' => $data['kode_periode'],
            'target' => $data['target'],
            'dibuat_oleh' => $request->user()->id,
        ]);
        $target->load('jenisPajak');

        $this->recordAudit('TARGET_CREATE', 'target_pajaks', $target->id, null, [
            'jenis_pajak_id' => $target->jenis_pajak_id,
            'kode_periode' => $target->kode_periode,
            'target' => (float) $target->target,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Target pajak berhasil dibuat.',
            'data' => $this->format($target),
        ], 201);
    }

    public function update(SaveTargetPajakRequest $request, TargetPajak $targetPajak): JsonResponse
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
        $targetPajak->refresh()->load('jenisPajak');

        $this->recordAudit('TARGET_UPDATE', 'target_pajaks', $targetPajak->id, $sebelum, [
            'jenis_pajak_id' => $targetPajak->jenis_pajak_id,
            'kode_periode' => $targetPajak->kode_periode,
            'target' => (float) $targetPajak->target,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Target pajak berhasil diperbarui.',
            'data' => $this->format($targetPajak),
        ]);
    }

    public function destroy(TargetPajak $targetPajak): JsonResponse
    {
        $sebelum = [
            'jenis_pajak_id' => $targetPajak->jenis_pajak_id,
            'kode_periode' => $targetPajak->kode_periode,
            'target' => (float) $targetPajak->target,
        ];

        $targetPajak->delete();

        $this->recordAudit('TARGET_DELETE', 'target_pajaks', $targetPajak->id, $sebelum, null);

        return response()->json([
            'success' => true,
            'message' => 'Target pajak berhasil dihapus.',
        ]);
    }

    private function format(TargetPajak $t): array
    {
        return [
            'id' => $t->id,
            'jenis_pajak_id' => $t->jenis_pajak_id,
            'jenis_pajak' => $t->jenisPajak ? [
                'id' => $t->jenisPajak->id,
                'kode' => $t->jenisPajak->kode_pajak,
                'nama' => $t->jenisPajak->nama_pajak,
            ] : null,
            'kode_periode' => $t->kode_periode,
            'jenis_periode' => $t->jenis_periode,
            'periode_label' => $t->periode_label,
            'target' => (float) $t->target,
            'target_label' => 'Rp '.number_format((float) $t->target, 0, ',', '.'),
        ];
    }
}
