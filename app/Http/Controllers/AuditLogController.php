<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user')->orderByDesc('created_at');

        if ($request->filled('aktivitas')) {
            $query->where('aktivitas', $request->aktivitas);
        }
        if ($request->filled('dari')) {
            $query->whereDate('created_at', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('created_at', '<=', $request->sampai);
        }

        $logs = $query->paginate(25)->withQueryString();
        $aktivitasList = AuditLog::select('aktivitas')->distinct()->orderBy('aktivitas')->pluck('aktivitas');

        return view('audit-log.index', [
            'logs' => $logs,
            'aktivitasList' => $aktivitasList,
            'filter' => $request->only(['aktivitas', 'dari', 'sampai']),
        ]);
    }

    public function show(AuditLog $auditLog): View
    {
        $auditLog->load('user');

        return view('audit-log.show', ['log' => $auditLog]);
    }
}
