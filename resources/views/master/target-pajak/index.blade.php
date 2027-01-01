<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Target Penerimaan — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:1200px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        .top-bar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
        h1{font-size:20px;margin:0}
        table{width:100%;border-collapse:collapse;font-size:13px;margin-top:16px}
        th,td{padding:9px 10px;border-bottom:1px solid #eee;text-align:left}
        th{background:#f9fafb;font-weight:600;font-size:12px;color:#555}
        .btn{padding:6px 12px;border:0;border-radius:4px;cursor:pointer;font-size:13px;text-decoration:none;display:inline-block;color:#fff}
        .btn-primary{background:#1e88e5}.btn-secondary{background:#666}.btn-danger{background:#e53935}.btn-sm{padding:4px 8px;font-size:12px}
        .alert{padding:10px;border-radius:4px;margin-top:16px;font-size:13px}
        .alert-success{background:#e6f7ec;color:#1a7f37}.alert-error{background:#fee;color:#c00}
        .filter{display:flex;gap:8px;margin-top:16px;align-items:center;flex-wrap:wrap}
        .filter select,.filter input{padding:8px 10px;border:1px solid #ccc;border-radius:4px;font-size:14px}
        .badge{padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600}
        .badge-tahunan{background:#e3f2fd;color:#1565c0}
        .badge-bulanan{background:#fff3e0;color:#e65100}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <div class="top-bar">
            <h1>Master Target Penerimaan</h1>
            <div>
                <a href="{{ url('/profile') }}" class="btn btn-secondary">Profil</a>
                <a href="{{ route('master.target-pajak.create') }}" class="btn btn-primary">+ Tambah Target</a>
            </div>
        </div>

        @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif

        <form method="GET" class="filter">
            <select name="jenis_pajak_id">
                <option value="">-- Semua Jenis Pajak --</option>
                @foreach ($jenisPajaks as $jp)
                    <option value="{{ $jp->id }}" {{ ($filter['jenis_pajak_id'] ?? '') == $jp->id ? 'selected' : '' }}>
                        {{ $jp->kode_pajak }} — {{ $jp->nama_pajak }}
                    </option>
                @endforeach
            </select>
            <select name="tahun">
                <option value="">-- Semua Tahun --</option>
                @foreach ($tahunList as $th)
                    <option value="{{ $th }}" {{ ($filter['tahun'] ?? '') === $th ? 'selected' : '' }}>{{ $th }}</option>
                @endforeach
            </select>
            <select name="jenis_periode">
                <option value="">-- Semua --</option>
                <option value="TAHUNAN" {{ ($filter['jenis_periode'] ?? '') === 'TAHUNAN' ? 'selected' : '' }}>TAHUNAN</option>
                <option value="BULANAN" {{ ($filter['jenis_periode'] ?? '') === 'BULANAN' ? 'selected' : '' }}>BULANAN</option>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            @if (array_filter($filter))
                <a href="{{ route('master.target-pajak.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <table>
            <thead>
                <tr>
                    <th>Jenis Pajak</th>
                    <th>Periode</th>
                    <th>Target</th>
                    <th style="width:180px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($targets as $t)
                <tr>
                    <td>
                        <strong>{{ $t->jenisPajak->kode_pajak ?? '—' }}</strong><br>
                        <span style="font-size:11px;color:#666">{{ $t->jenisPajak->nama_pajak ?? '' }}</span>
                    </td>
                    <td>
                        <span class="badge badge-{{ strtolower($t->jenis_periode) }}">{{ $t->periode_label }}</span>
                    </td>
                    <td><strong>Rp {{ number_format((float) $t->target, 0, ',', '.') }}</strong></td>
                    <td>
                        <a href="{{ route('master.target-pajak.edit', $t) }}" class="btn btn-sm btn-primary">Edit</a>
                        <form action="{{ route('master.target-pajak.destroy', $t) }}" method="POST" style="display:inline"
                              onsubmit="return confirm('Hapus target ini?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" style="text-align:center;color:#999;padding:20px">Belum ada target.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top:16px;font-size:13px;color:#666">
            Menampilkan {{ $targets->firstItem() ?? 0 }}–{{ $targets->lastItem() ?? 0 }} dari {{ $targets->total() }}
            @if ($targets->previousPageUrl()) · <a href="{{ $targets->previousPageUrl() }}">← Sebelumnya</a> @endif
            @if ($targets->nextPageUrl()) · <a href="{{ $targets->nextPageUrl() }}">Berikutnya →</a> @endif
        </div>
    </div>
</div>
</body>
</html>
