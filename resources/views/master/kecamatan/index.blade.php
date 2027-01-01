<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Master Kecamatan — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:1000px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        .top-bar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
        h1{font-size:20px;margin:0}
        table{width:100%;border-collapse:collapse;font-size:14px;margin-top:16px}
        th,td{padding:10px;border-bottom:1px solid #eee;text-align:left}
        th{background:#f9fafb;font-weight:600;font-size:13px;color:#555}
        .btn{padding:6px 12px;border:0;border-radius:4px;cursor:pointer;font-size:13px;text-decoration:none;display:inline-block;color:#fff}
        .btn-primary{background:#1e88e5}
        .btn-danger{background:#e53935}
        .btn-success{background:#43a047}
        .btn-secondary{background:#666}
        .btn-sm{padding:4px 8px;font-size:12px}
        .alert{padding:10px;border-radius:4px;margin-top:16px;font-size:13px}
        .alert-success{background:#e6f7ec;color:#1a7f37}
        .alert-error{background:#fee;color:#c00}
        .search-form{display:flex;gap:8px;margin-top:16px;align-items:center}
        .search-form input{flex:1;padding:8px 10px;border:1px solid #ccc;border-radius:4px;font-size:14px;max-width:400px}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <div class="top-bar">
            <h1>Master Kecamatan</h1>
            <div>
                <a href="{{ url('/profile') }}" class="btn btn-secondary">Profil</a>
                <a href="{{ route('master.kelurahan.index') }}" class="btn btn-secondary">Kelurahan →</a>
                <a href="{{ route('master.kecamatan.create') }}" class="btn btn-primary">+ Tambah Kecamatan</a>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="GET" class="search-form">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode atau nama kecamatan...">
            <button type="submit" class="btn btn-primary">Cari</button>
            @if ($search)
                <a href="{{ route('master.kecamatan.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kecamatan</th>
                    <th>Jumlah Kelurahan</th>
                    <th style="width:180px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kecamatans as $k)
                <tr>
                    <td><strong>{{ $k->kode_kecamatan }}</strong></td>
                    <td>{{ $k->nama_kecamatan }}</td>
                    <td>{{ $k->kelurahans_count }} kelurahan</td>
                    <td>
                        <a href="{{ route('master.kecamatan.edit', $k) }}" class="btn btn-sm btn-primary">Edit</a>
                        <form action="{{ route('master.kecamatan.destroy', $k) }}" method="POST" style="display:inline"
                              onsubmit="return confirm('Hapus kecamatan ini?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" style="text-align:center;color:#999;padding:20px">Belum ada kecamatan.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top:16px;font-size:13px;color:#666">
            Menampilkan {{ $kecamatans->firstItem() ?? 0 }}–{{ $kecamatans->lastItem() ?? 0 }} dari {{ $kecamatans->total() }}
            @if ($kecamatans->previousPageUrl()) · <a href="{{ $kecamatans->previousPageUrl() }}">← Sebelumnya</a> @endif
            @if ($kecamatans->nextPageUrl()) · <a href="{{ $kecamatans->nextPageUrl() }}">Berikutnya →</a> @endif
        </div>
    </div>
</div>
</body>
</html>
