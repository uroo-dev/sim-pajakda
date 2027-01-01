<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Audit Log — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:900px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        h1{font-size:18px;margin-top:0}
        table{width:100%;border-collapse:collapse;font-size:13px;margin-top:16px}
        td{padding:8px 4px;border-bottom:1px solid #eee;vertical-align:top}
        td:first-child{color:#666;width:180px}
        pre{background:#f6f8fa;padding:12px;border-radius:4px;font-size:12px;overflow-x:auto;margin:0}
        .btn{display:inline-block;padding:8px 14px;background:#666;color:#fff;text-decoration:none;border-radius:4px;font-size:13px;margin-top:16px}
        .section{margin-top:16px}
        .section h3{font-size:14px;margin-bottom:4px;color:#333}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <h1>Detail Audit Log #{{ $log->id }}</h1>

        <table>
            <tr><td>Waktu</td><td>{{ $log->created_at->format('d M Y H:i:s') }}</td></tr>
            <tr><td>User</td><td>{{ $log->user->name ?? '—' }} ({{ $log->user->email ?? '—' }})</td></tr>
            <tr><td>Aktivitas</td><td><strong>{{ $log->aktivitas }}</strong></td></tr>
            <tr><td>Tabel</td><td>{{ $log->nama_tabel ?? '—' }}</td></tr>
            <tr><td>Record ID</td><td>{{ $log->record_id ?? '—' }}</td></tr>
            <tr><td>IP Address</td><td>{{ $log->ip_address ?? '—' }}</td></tr>
            <tr><td>User Agent</td><td style="font-size:12px;color:#555">{{ $log->user_agent ?? '—' }}</td></tr>
        </table>

        @if ($log->data_sebelum)
        <div class="section">
            <h3>Data Sebelum</h3>
            <pre>{{ json_encode($log->data_sebelum, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
        @endif

        @if ($log->data_sesudah)
        <div class="section">
            <h3>Data Sesudah</h3>
            <pre>{{ json_encode($log->data_sesudah, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
        @endif

        <a href="{{ route('audit-logs.index') }}" class="btn">← Kembali</a>
    </div>
</div>
</body>
</html>
