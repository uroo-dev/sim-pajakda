<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Master Kelurahan — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:1100px;margin:auto}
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
        .filter{display:flex;gap:8px;margin-top:16px;align-items:center;flex-wrap:wrap}
        .filter input,.filter select{padding:8px 10px;border:1px solid #ccc;border-radius:4px;font-size:14px}
        .badge{background:#e3f2fd;color:#1565c0;padding:2px 8px;border-radius:4px;font-size:12px}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <div class="top-bar">
            <h1>Master Kelurahan</h1>
            <div>
                <a href="{{ url('/profile') }}" class="btn btn-secondary">Profil</a>
                <a href="{{ route('master.kecamatan.index') }}" class="btn btn-secondary">← Kecamatan</a>
                <a href="{{ route('master.kelurahan.create') }}" class="btn btn-primary">+ Tambah Kelurahan</a>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="GET" class="filter">
            <select name="kecamatan_id">
                <option value="">-- Semua Kecamatan --</option>
                @foreach ($kecamatans as $kec)
                    <option value="{{ $kec->id }}" {{ ($filter['kecamatan_id'] ?? '') == $kec->id ? 'selected' : '' }}>
                        {{ $kec->nama_kecamatan }}
                    </option>
                @endforeach
            </select>
            <input type="text" name="search" value="{{ $filter['search'] ?? '' }}" placeholder="Cari kode atau nama kelurahan...">
            <button type="submit" class="btn btn-primary">Filter</button>
            @if (!empty($filter['search']) || !empty($filter['kecamatan_id']))
                <a href="{{ route('master.kelurahan.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kelurahan</th>
                    <th>Kecamatan</th>
                    <th style="width:180px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kelurahans as $k)
                <tr>
                    <td><strong>{{ $k->kode_kelurahan }}</strong></td>
                    <td>{{ $k->nama_kelurahan }}</td>
                    <td>
                        @if ($k->kecamatan)
                            <span class="badge">{{ $k->kecamatan->nama_kecamatan }}</span>
                        @else
                            <span style="color:#999">—</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('master.kelurahan.edit', $k) }}" class="btn btn-sm btn-primary">Edit</a>
                        <form action="{{ route('master.kelurahan.destroy', $k) }}" method="POST" style="display:inline"
                              onsubmit="return confirm('Hapus kelurahan ini?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" style="text-align:center;color:#999;padding:20px">Belum ada kelurahan.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top:16px;font-size:13px;color:#666">
            Menampilkan {{ $kelurahans->firstItem() ?? 0 }}–{{ $kelurahans->lastItem() ?? 0 }} dari {{ $kelurahans->total() }}
            @if ($kelurahans->previousPageUrl()) · <a href="{{ $kelurahans->previousPageUrl() }}">← Sebelumnya</a> @endif
            @if ($kelurahans->nextPageUrl()) · <a href="{{ $kelurahans->nextPageUrl() }}">Berikutnya →</a> @endif
        </div>
    </div>
</div>
</body>
</html>
