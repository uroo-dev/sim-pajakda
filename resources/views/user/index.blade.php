<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen User — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:1100px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        h1{font-size:20px;margin:0}
        table{width:100%;border-collapse:collapse;font-size:14px;margin-top:16px}
        th,td{padding:10px;border-bottom:1px solid #eee;text-align:left}
        th{background:#f9fafb;font-weight:600}
        .badge{padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600}
        .badge-aktif{background:#e6f7ec;color:#1a7f37}
        .badge-nonaktif{background:#fee;color:#c00}
        .btn{padding:6px 12px;border:0;border-radius:4px;cursor:pointer;font-size:13px;text-decoration:none;display:inline-block;color:#fff}
        .btn-primary{background:#1e88e5}
        .btn-danger{background:#e53935}
        .btn-success{background:#43a047}
        .btn-secondary{background:#666}
        .btn-sm{padding:4px 8px;font-size:12px}
        .alert{padding:10px;border-radius:4px;margin-top:16px;font-size:13px}
        .alert-success{background:#e6f7ec;color:#1a7f37}
        .alert-error{background:#fee;color:#c00}
        .top-bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <div class="top-bar">
            <h1>Manajemen User</h1>
            <div>
                <a href="{{ url('/profile') }}" class="btn btn-secondary">Profil</a>
                <a href="{{ route('users.create') }}" class="btn btn-primary">+ Tambah User</a>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th style="width:220px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                <tr>
                    <td>{{ $u->id }}</td>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->role->nama_role ?? '-' }}</td>
                    <td>
                        <span class="badge badge-{{ strtolower($u->status) }}">{{ $u->status }}</span>
                    </td>
                    <td>
                        <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-primary">Edit</a>
                        @if ($u->status === 'AKTIF')
                            <form action="{{ route('users.deactivate', $u) }}" method="POST" style="display:inline"
                                  onsubmit="return confirm('Nonaktifkan user ini?');">
                                @csrf
                                <button class="btn btn-sm btn-danger">Nonaktifkan</button>
                            </form>
                        @else
                            <form action="{{ route('users.activate', $u) }}" method="POST" style="display:inline">
                                @csrf
                                <button class="btn btn-sm btn-success">Aktifkan</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center;color:#999;padding:20px">Belum ada user.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top:16px;font-size:13px;color:#666">
            Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} user
            @if ($users->previousPageUrl()) · <a href="{{ $users->previousPageUrl() }}">← Sebelumnya</a> @endif
            @if ($users->nextPageUrl()) · <a href="{{ $users->nextPageUrl() }}">Berikutnya →</a> @endif
        </div>
    </div>
</div>
</body>
</html>
