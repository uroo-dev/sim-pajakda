<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SaveAturanJatuhTempoRequest;
use App\Models\AturanJatuhTempo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AturanJatuhTempoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AturanJatuhTempo::with('jenisPajak')->orderBy('jenis_pajak_id')->orderByDesc('tanggal_mulai');

        if ($request->filled('jenis_pajak_id')) {
            $query->where('jenis_pajak_id', (int) $request->jenis_pajak_id);
        }
        if ($request->filled('tipe_aturan')) {
            $query->where('tipe_aturan', strtoupper((string) $request->tipe_aturan));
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

    public function show(AturanJatuhTempo $aturanJatuhTempo): JsonResponse
    {
        $aturanJatuhTempo->load('jenisPajak');

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->format($aturanJatuhTempo),
        ]);
    }

    public function store(SaveAturanJatuhTempoRequest $request): JsonResponse
    {
        $data = $request->validated();

        $aturan = AturanJatuhTempo::create([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'tipe_aturan' => $data['tipe_aturan'],
            'jumlah_hari' => $data['jumlah_hari'] ?? null,
            'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'] ?? null,
            'pergeseran_bulan' => $data['pergeseran_bulan'] ?? null,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'] ?? null,
            'dibuat_oleh' => $request->user()->id,
        ]);
        $aturan->load('jenisPajak');

        $this->recordAudit('ATURAN_JATUH_TEMPO_CREATE', 'aturan_jatuh_tempos', $aturan->id, null, [
            'jenis_pajak_id' => $aturan->jenis_pajak_id,
            'tipe' => $aturan->tipe_aturan,
            'deskripsi' => $aturan->deskripsi_aturan,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Aturan jatuh tempo berhasil dibuat.',
            'data' => $this->format($aturan),
        ], 201);
    }

    public function update(SaveAturanJatuhTempoRequest $request, AturanJatuhTempo $aturanJatuhTempo): JsonResponse
    {
        $data = $request->validated();

        $sebelum = [
            'tipe' => $aturanJatuhTempo->tipe_aturan,
            'deskripsi' => $aturanJatuhTempo->deskripsi_aturan,
        ];

        $aturanJatuhTempo->update([
            'jenis_pajak_id' => $data['jenis_pajak_id'],
            'tipe_aturan' => $data['tipe_aturan'],
            'jumlah_hari' => $data['jumlah_hari'] ?? null,
            'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'] ?? null,
            'pergeseran_bulan' => $data['pergeseran_bulan'] ?? null,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_akhir' => $data['tanggal_akhir'] ?? null,
        ]);
        $aturanJatuhTempo->refresh()->load('jenisPajak');

        $this->recordAudit('ATURAN_JATUH_TEMPO_UPDATE', 'aturan_jatuh_tempos', $aturanJatuhTempo->id, $sebelum, [
            'tipe' => $aturanJatuhTempo->tipe_aturan,
            'deskripsi' => $aturanJatuhTempo->deskripsi_aturan,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Aturan jatuh tempo berhasil diperbarui.',
            'data' => $this->format($aturanJatuhTempo),
        ]);
    }

    private function format(AturanJatuhTempo $a): array
    {
        return [
            'id' => $a->id,
            'jenis_pajak_id' => $a->jenis_pajak_id,
            'jenis_pajak' => $a->jenisPajak ? [
                'id' => $a->jenisPajak->id,
                'kode' => $a->jenisPajak->kode_pajak,
                'nama' => $a->jenisPajak->nama_pajak,
            ] : null,
            'tipe_aturan' => $a->tipe_aturan,
            'jumlah_hari' => $a->jumlah_hari,
            'tanggal_jatuh_tempo' => $a->tanggal_jatuh_tempo,
            'pergeseran_bulan' => $a->pergeseran_bulan,
            'deskripsi_aturan' => $a->deskripsi_aturan,
            'tanggal_mulai' => $a->tanggal_mulai?->toDateString(),
            'tanggal_akhir' => $a->tanggal_akhir?->toDateString(),
            'status' => $a->status,
        ];
    }
}
