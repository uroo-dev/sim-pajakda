<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Master Jenis Pajak — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:1200px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        .top-bar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
        h1{font-size:20px;margin:0}
        table{width:100%;border-collapse:collapse;font-size:13px;margin-top:16px}
        th,td{padding:9px 10px;border-bottom:1px solid #eee;text-align:left;vertical-align:top}
        th{background:#f9fafb;font-weight:600;font-size:12px;color:#555}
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
        .badge{padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600}
        .badge-self{background:#e3f2fd;color:#1565c0}
        .badge-official{background:#fff3e0;color:#e65100}
        .badge-aktif{background:#e6f7ec;color:#1a7f37}
        .badge-nonaktif{background:#fee;color:#c00}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <div class="top-bar">
            <h1>Master Jenis Pajak</h1>
            <div>
                <a href="{{ url('/profile') }}" class="btn btn-secondary">Profil</a>
                <a href="{{ route('master.jenis-pajak.create') }}" class="btn btn-primary">+ Tambah Jenis Pajak</a>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="GET" class="filter">
            <input type="text" name="search" value="{{ $filter['search'] ?? '' }}" placeholder="Cari kode atau nama...">
            <select name="metode">
                <option value="">-- Semua Metode --</option>
                <option value="SELF"     {{ ($filter['metode'] ?? '') === 'SELF'     ? 'selected' : '' }}>SELF</option>
                <option value="OFFICIAL" {{ ($filter['metode'] ?? '') === 'OFFICIAL' ? 'selected' : '' }}>OFFICIAL</option>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            @if (!empty($filter['search']) || !empty($filter['metode']))
                <a href="{{ route('master.jenis-pajak.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Pajak</th>
                    <th>Metode</th>
                    <th>Periode</th>
                    <th>Dasar Pengenaan</th>
                    <th>Status</th>
                    <th style="width:180px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jenisPajaks as $j)
                <tr>
                    <td><strong>{{ $j->kode_pajak }}</strong></td>
                    <td>{{ $j->nama_pajak }}</td>
                    <td>
                        <span class="badge badge-{{ strtolower($j->metode_penetapan) }}">{{ $j->metode_penetapan }}</span>
                    </td>
                    <td>{{ $j->periode }}</td>
                    <td style="font-size:12px;color:#555">{{ $j->dasar_pengenaan ?? '—' }}</td>
                    <td>
                        <span class="badge badge-{{ strtolower($j->status ? 'aktif' : 'nonaktif') }}">
                            {{ $j->status ? 'AKTIF' : 'NONAKTIF' }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('master.jenis-pajak.edit', $j) }}" class="btn btn-sm btn-primary">Edit</a>
                        <form action="{{ route('master.jenis-pajak.toggle', $j) }}" method="POST" style="display:inline"
                              onsubmit="return confirm('{{ $j->status ? 'Nonaktifkan' : 'Aktifkan' }} jenis pajak ini?');">
                            @csrf
                            <button class="btn btn-sm {{ $j->status ? 'btn-danger' : 'btn-success' }}">
                                {{ $j->status ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;color:#999;padding:20px">Belum ada jenis pajak.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top:16px;font-size:13px;color:#666">
            Menampilkan {{ $jenisPajaks->firstItem() ?? 0 }}–{{ $jenisPajaks->lastItem() ?? 0 }} dari {{ $jenisPajaks->total() }}
            @if ($jenisPajaks->previousPageUrl()) · <a href="{{ $jenisPajaks->previousPageUrl() }}">← Sebelumnya</a> @endif
            @if ($jenisPajaks->nextPageUrl()) · <a href="{{ $jenisPajaks->nextPageUrl() }}">Berikutnya →</a> @endif
        </div>
    </div>
</div>
</body>
</html>
