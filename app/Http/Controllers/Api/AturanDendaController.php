<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SaveAturanDendaRequest;
use App\Models\AturanDenda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AturanDendaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AturanDenda::with('jenisPajak')->orderBy('jenis_pajak_id')->orderByDesc('tanggal_mulai');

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

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => collect($data->items())->map(fn ($a) => $this->format($a))->all(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ]);
    }

    public function show(AturanDenda $aturanDenda): JsonResponse
    {
        $aturanDenda->load('jenisPajak');

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->format($aturanDenda),
        ]);
    }

    public function store(SaveAturanDendaRequest $request): JsonResponse
    {
        $data = $request->validated();

        $aturan = AturanDenda::create([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'persentase_per_bulan' => $data['persentase_per_bulan'],
            'batas_maksimal_persentase' => $data['batas_maksimal_persentase'] ?? null,
            'batas_maksimal_nominal' => $data['batas_maksimal_nominal'] ?? null,
            'masa_tenggang_hari' => $data['masa_tenggang_hari'] ?? 0,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'] ?? null,
            'dibuat_oleh' => $request->user()->id,
        ]);
        $aturan->load('jenisPajak');

        $this->recordAudit('ATURAN_DENDA_CREATE', 'aturan_dendas', $aturan->id, null, [
            'jenis_pajak_id' => $aturan->jenis_pajak_id,
            'persentase' => (float) $aturan->persentase_per_bulan,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Aturan denda berhasil dibuat.',
            'data' => $this->format($aturan),
        ], 201);
    }

    public function update(SaveAturanDendaRequest $request, AturanDenda $aturanDenda): JsonResponse
    {
        $data = $request->validated();

        $sebelum = [
            'persentase' => (float) $aturanDenda->persentase_per_bulan,
            'batas' => $aturanDenda->batas_maksimal_persentase ? (float) $aturanDenda->batas_maksimal_persentase : null,
        ];

        $aturanDenda->update([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'persentase_per_bulan' => $data['persentase_per_bulan'],
            'batas_maksimal_persentase' => $data['batas_maksimal_persentase'] ?? null,
            'batas_maksimal_nominal' => $data['batas_maksimal_nominal'] ?? null,
            'masa_tenggang_hari' => $data['masa_tenggang_hari'] ?? 0,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'] ?? null,
        ]);
        $aturanDenda->refresh()->load('jenisPajak');

        $this->recordAudit('ATURAN_DENDA_UPDATE', 'aturan_dendas', $aturanDenda->id, $sebelum, [
            'persentase' => (float) $aturanDenda->persentase_per_bulan,
            'batas' => $aturanDenda->batas_maksimal_persentase ? (float) $aturanDenda->batas_maksimal_persentase : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Aturan denda berhasil diperbarui.',
            'data' => $this->format($aturanDenda),
        ]);
    }

    private function format(AturanDenda $a): array
    {
        return [
            'id' => $a->id,
            'jenis_pajak_id' => $a->jenis_pajak_id,
            'jenis_pajak' => $a->jenisPajak ? [
                'id' => $a->jenisPajak->id,
                'kode' => $a->jenisPajak->kode_pajak,
                'nama' => $a->jenisPajak->nama_pajak,
            ] : null,
            'persentase_per_bulan' => (float) $a->persentase_per_bulan,
            'batas_maksimal_persentase' => $a->batas_maksimal_persentase ? (float) $a->batas_maksimal_persentase : null,
            'batas_maksimal_nominal' => $a->batas_maksimal_nominal ? (float) $a->batas_maksimal_nominal : null,
            'masa_tenggang_hari' => $a->masa_tenggang_hari,
            'tanggal_mulai' => $a->tanggal_mulai?->toDateString(),
            'tanggal_akhir' => $a->tanggal_akhir?->toDateString(),
            'status' => $a->status,
        ];
    }
}
