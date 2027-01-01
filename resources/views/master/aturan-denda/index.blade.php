<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Aturan Denda — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:1150px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        .top-bar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
        h1{font-size:20px;margin:0}
        table{width:100%;border-collapse:collapse;font-size:13px;margin-top:16px}
        th,td{padding:9px 10px;border-bottom:1px solid #eee;text-align:left}
        th{background:#f9fafb;font-weight:600;font-size:12px;color:#555}
        .btn{padding:6px 12px;border:0;border-radius:4px;cursor:pointer;font-size:13px;text-decoration:none;display:inline-block;color:#fff}
        .btn-primary{background:#1e88e5}.btn-secondary{background:#666}.btn-sm{padding:4px 8px;font-size:12px}
        .alert{padding:10px;border-radius:4px;margin-top:16px;font-size:13px}
        .alert-success{background:#e6f7ec;color:#1a7f37}.alert-error{background:#fee;color:#c00}
        .filter{display:flex;gap:8px;margin-top:16px;align-items:center;flex-wrap:wrap}
        .filter select{padding:8px 10px;border:1px solid #ccc;border-radius:4px;font-size:14px}
        .badge{padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600}
        .badge-aktif{background:#e6f7ec;color:#1a7f37}.badge-akan{background:#e3f2fd;color:#1565c0}.badge-expired{background:#fee;color:#c00}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <div class="top-bar">
            <h1>Master Aturan Denda</h1>
            <div>
                <a href="{{ url('/profile') }}" class="btn btn-secondary">Profil</a>
                <a href="{{ route('master.aturan-jatuh-tempo.index') }}" class="btn btn-secondary">← Jatuh Tempo</a>
                <a href="{{ route('master.aturan-denda.create') }}" class="btn btn-primary">+ Tambah Aturan</a>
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
            <button type="submit" class="btn btn-primary">Filter</button>
            @if (!empty($filter['jenis_pajak_id']))
                <a href="{{ route('master.aturan-denda.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <table>
            <thead>
                <tr>
                    <th>Jenis Pajak</th>
                    <th>% / Bulan</th>
                    <th>Batas Maks</th>
                    <th>Tenggang</th>
                    <th>Masa Berlaku</th>
                    <th>Status</th>
                    <th style="width:80px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($aturans as $a)
                <tr>
                    <td>
                        <strong>{{ $a->jenisPajak->kode_pajak ?? '—' }}</strong><br>
                        <span style="font-size:11px;color:#666">{{ $a->jenisPajak->nama_pajak ?? '' }}</span>
                    </td>
                    <td><strong>{{ rtrim(rtrim(number_format((float) $a->persentase_per_bulan, 4, '.', ''), '0'), '.') }}%</strong></td>
                    <td style="font-size:12px">
                        @if ($a->batas_maksimal_persentase)
                            {{ rtrim(rtrim(number_format((float) $a->batas_maksimal_persentase, 4, '.', ''), '0'), '.') }}%
                        @endif
                        @if ($a->batas_maksimal_nominal)
                            <br>Rp {{ number_format((float) $a->batas_maksimal_nominal, 0, ',', '.') }}
                        @endif
                        @if (!$a->batas_maksimal_persentase && !$a->batas_maksimal_nominal)
                            <span style="color:#999">—</span>
                        @endif
                    </td>
                    <td style="font-size:12px">{{ $a->masa_tenggang_hari }} hari</td>
                    <td style="font-size:12px">
                        {{ $a->tanggal_mulai?->format('d M Y') }}
                        @if ($a->tanggal_akhir)
                            <br>s/d {{ $a->tanggal_akhir->format('d M Y') }}
                        @else
                            <br><span style="color:#999">tanpa batas</span>
                        @endif
                    </td>
                    <td>
                        @php
                            $cls = match($a->status) {
                                'AKTIF' => 'badge-aktif',
                                'AKAN_DATANG' => 'badge-akan',
                                default => 'badge-expired',
                            };
                        @endphp
                        <span class="badge {{ $cls }}">{{ $a->status }}</span>
                    </td>
                    <td><a href="{{ route('master.aturan-denda.edit', $a) }}" class="btn btn-sm btn-primary">Edit</a></td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;color:#999;padding:20px">Belum ada aturan denda.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top:16px;font-size:13px;color:#666">
            Menampilkan {{ $aturans->firstItem() ?? 0 }}–{{ $aturans->lastItem() ?? 0 }} dari {{ $aturans->total() }}
            @if ($aturans->previousPageUrl()) · <a href="{{ $aturans->previousPageUrl() }}">← Sebelumnya</a> @endif
            @if ($aturans->nextPageUrl()) · <a href="{{ $aturans->nextPageUrl() }}">Berikutnya →</a> @endif
        </div>
    </div>
</div>
</body>
</html>
