<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SaveTarifPajakRequest;
use App\Models\TarifPajak;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TarifPajakController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = TarifPajak::with('jenisPajak')->orderBy('jenis_pajak_id')->orderByDesc('tanggal_mulai');

        if ($request->filled('jenis_pajak_id')) {
            $query->where('jenis_pajak_id', (int) $request->jenis_pajak_id);
        }
        if ($request->filled('jenis_tarif')) {
            $query->where('jenis_tarif', strtoupper((string) $request->jenis_tarif));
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

        $perPage = (int) $request->query('per_page', 15);
        $perPage = min(max($perPage, 1), 100);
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

    public function show(TarifPajak $tarifPajak): JsonResponse
    {
        $tarifPajak->load('jenisPajak');

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->format($tarifPajak),
        ]);
    }

    public function store(SaveTarifPajakRequest $request): JsonResponse
    {
        $data = $request->validated();

        $tarif = TarifPajak::create([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'jenis_tarif' => $data['jenis_tarif'],
            'tarif' => $data['tarif'],
            'satuan' => $data['satuan'] ?? null,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
            'dibuat_oleh' => $request->user()->id,
        ]);
        $tarif->load('jenisPajak');

        $this->recordAudit('TARIF_CREATE', 'tarif_pajaks', $tarif->id, null, [
            'jenis_pajak_id' => $tarif->jenis_pajak_id,
            'jenis_tarif' => $tarif->jenis_tarif,
            'tarif' => (float) $tarif->tarif,
            'tanggal_mulai' => $tarif->tanggal_mulai?->toDateString(),
            'tanggal_akhir' => $tarif->tanggal_akhir?->toDateString(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tarif pajak berhasil dibuat.',
            'data' => $this->format($tarif),
        ], 201);
    }

    public function update(SaveTarifPajakRequest $request, TarifPajak $tarifPajak): JsonResponse
    {
        $data = $request->validated();

        $sebelum = [
            'jenis_tarif' => $tarifPajak->jenis_tarif,
            'tarif' => (float) $tarifPajak->tarif,
            'tanggal_mulai' => $tarifPajak->tanggal_mulai?->toDateString(),
            'tanggal_akhir' => $tarifPajak->tanggal_akhir?->toDateString(),
        ];

        $tarifPajak->update([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'jenis_tarif' => $data['jenis_tarif'],
            'tarif' => $data['tarif'],
            'satuan' => $data['satuan'] ?? null,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
        ]);
        $tarifPajak->refresh()->load('jenisPajak');

        $sesudah = [
            'jenis_tarif' => $tarifPajak->jenis_tarif,
            'tarif' => (float) $tarifPajak->tarif,
            'tanggal_mulai' => $tarifPajak->tanggal_mulai?->toDateString(),
            'tanggal_akhir' => $tarifPajak->tanggal_akhir?->toDateString(),
        ];

        $this->recordAudit('TARIF_UPDATE', 'tarif_pajaks', $tarifPajak->id, $sebelum, $sesudah);

        return response()->json([
            'success' => true,
            'message' => 'Tarif pajak berhasil diperbarui.',
            'data' => $this->format($tarifPajak),
        ]);
    }

    private function format(TarifPajak $t): array
    {
        return [
            'id' => $t->id,
            'jenis_pajak_id' => $t->jenis_pajak_id,
            'jenis_pajak' => $t->jenisPajak ? [
                'id' => $t->jenisPajak->id,
                'kode' => $t->jenisPajak->kode_pajak,
                'nama' => $t->jenisPajak->nama_pajak,
            ] : null,
            'jenis_tarif' => $t->jenis_tarif,
            'tarif' => (float) $t->tarif,
            'satuan' => $t->satuan,
            'nilai_label' => $t->nilai_label,
            'tanggal_mulai' => $t->tanggal_mulai?->toDateString(),
            'tanggal_akhir' => $t->tanggal_akhir?->toDateString(),
            'status' => $t->status,
            'keterangan' => $t->keterangan,
        ];
    }
}
