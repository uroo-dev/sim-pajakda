<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::with('user')->orderByDesc('created_at');

        if ($request->filled('aktivitas')) {
            $query->where('aktivitas', $request->aktivitas);
        }
        if ($request->filled('nama_tabel')) {
            $query->where('nama_tabel', $request->nama_tabel);
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->user_id);
        }
        if ($request->filled('dari')) {
            $query->whereDate('created_at', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('created_at', '<=', $request->sampai);
        }

        $perPage = (int) $request->query('per_page', 20);
        $perPage = min(max($perPage, 1), 100);

        $logs = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => collect($logs->items())->map(fn ($l) => $this->formatLog($l))->all(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
                'last_page' => $logs->lastPage(),
            ],
        ]);
    }

    public function show(AuditLog $auditLog): JsonResponse
    {
        $auditLog->load('user');

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->formatLog($auditLog, true),
        ]);
    }

    private function formatLog(AuditLog $log, bool $detail = false): array
    {
        $base = [
            'id' => $log->id,
            'aktivitas' => $log->aktivitas,
            'nama_tabel' => $log->nama_tabel,
            'record_id' => $log->record_id,
            'waktu' => $log->created_at?->toIso8601String(),
            'user' => $log->user ? [
                'id' => $log->user->id,
                'name' => $log->user->name,
                'email' => $log->user->email,
            ] : null,
            'ip_address' => $log->ip_address,
        ];

        if ($detail) {
            $base['data_sebelum'] = $log->data_sebelum;
            $base['data_sesudah'] = $log->data_sesudah;
            $base['user_agent'] = $log->user_agent;
        }

        return $base;
    }
}
