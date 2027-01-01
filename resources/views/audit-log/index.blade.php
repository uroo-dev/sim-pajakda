<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Audit Log — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:1200px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        h1{font-size:20px;margin:0}
        table{width:100%;border-collapse:collapse;font-size:13px;margin-top:16px}
        th,td{padding:8px 10px;border-bottom:1px solid #eee;text-align:left;vertical-align:top}
        th{background:#f9fafb;font-weight:600;font-size:12px;color:#555}
        .badge{padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;background:#e3f2fd;color:#1565c0}
        .badge-warn{background:#fff3e0;color:#e65100}
        .badge-danger{background:#fee;color:#c00}
        .badge-success{background:#e6f7ec;color:#1a7f37}
        .btn{padding:6px 12px;border:0;border-radius:4px;cursor:pointer;font-size:12px;text-decoration:none;display:inline-block;color:#fff;background:#1e88e5}
        .btn-sm{padding:4px 8px;font-size:11px;background:#666}
        .filter{display:flex;gap:12px;margin-top:16px;flex-wrap:wrap;align-items:end}
        .filter label{font-size:12px;color:#555;display:block}
        .filter input,.filter select{padding:6px 8px;border:1px solid #ccc;border-radius:4px;font-size:13px}
        .top-bar{display:flex;justify-content:space-between;align-items:center}
        .muted{color:#999;font-size:12px}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <div class="top-bar">
            <h1>Audit Log</h1>
            <a href="{{ url('/profile') }}" class="btn btn-sm">Profil</a>
        </div>

        <form method="GET" action="{{ route('audit-logs.index') }}" class="filter">
            <div>
                <label>Aktivitas</label>
                <select name="aktivitas">
                    <option value="">-- Semua --</option>
                    @foreach ($aktivitasList as $akt)
                        <option value="{{ $akt }}" {{ ($filter['aktivitas'] ?? '') === $akt ? 'selected' : '' }}>{{ $akt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Dari</label>
                <input type="date" name="dari" value="{{ $filter['dari'] ?? '' }}">
            </div>
            <div>
                <label>Sampai</label>
                <input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}">
            </div>
            <div>
                <button type="submit" class="btn">Filter</button>
                <a href="{{ route('audit-logs.index') }}" class="btn btn-sm">Reset</a>
            </div>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>User</th>
                    <th>Aktivitas</th>
                    <th>Tabel</th>
                    <th>Record ID</th>
                    <th>IP</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->created_at->format('d M Y H:i:s') }}</td>
                    <td>{{ $log->user->name ?? '—' }}<br><span class="muted">{{ $log->user->email ?? '' }}</span></td>
                    <td>
                        @php
                            $cls = str_contains($log->aktivitas, 'GAGAL') || str_contains($log->aktivitas, 'BLOKIR') ? 'badge-danger'
                                 : (str_contains($log->aktivitas, 'DEACTIVATE') || str_contains($log->aktivitas, 'LOGOUT') ? 'badge-warn'
                                 : (str_contains($log->aktivitas, 'CREATE') || str_contains($log->aktivitas, 'LOGIN_SUKSES') ? 'badge-success' : ''));
                        @endphp
                        <span class="badge {{ $cls }}">{{ $log->aktivitas }}</span>
                    </td>
                    <td>{{ $log->nama_tabel ?? '—' }}</td>
                    <td>{{ $log->record_id ?? '—' }}</td>
                    <td>{{ $log->ip_address ?? '—' }}</td>
                    <td><a href="{{ route('audit-logs.show', $log) }}" class="btn btn-sm">Detail</a></td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;color:#999;padding:20px">Belum ada audit log.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top:16px;font-size:12px;color:#666">
            Menampilkan {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} dari {{ $logs->total() }} log
            @if ($logs->previousPageUrl()) · <a href="{{ $logs->previousPageUrl() }}">← Sebelumnya</a> @endif
            @if ($logs->nextPageUrl()) · <a href="{{ $logs->nextPageUrl() }}">Berikutnya →</a> @endif
        </div>
    </div>
</div>
</body>
</html>
