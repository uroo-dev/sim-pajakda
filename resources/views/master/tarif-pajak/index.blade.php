<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Master Tarif Pajak — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:1250px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        .top-bar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
        h1{font-size:20px;margin:0}
        table{width:100%;border-collapse:collapse;font-size:13px;margin-top:16px}
        th,td{padding:9px 10px;border-bottom:1px solid #eee;text-align:left}
        th{background:#f9fafb;font-weight:600;font-size:12px;color:#555}
        .btn{padding:6px 12px;border:0;border-radius:4px;cursor:pointer;font-size:13px;text-decoration:none;display:inline-block;color:#fff}
        .btn-primary{background:#1e88e5}
        .btn-secondary{background:#666}
        .btn-sm{padding:4px 8px;font-size:12px}
        .alert{padding:10px;border-radius:4px;margin-top:16px;font-size:13px}
        .alert-success{background:#e6f7ec;color:#1a7f37}
        .alert-error{background:#fee;color:#c00}
        .filter{display:flex;gap:8px;margin-top:16px;align-items:center;flex-wrap:wrap}
        .filter select{padding:8px 10px;border:1px solid #ccc;border-radius:4px;font-size:14px}
        .badge{padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600}
        .badge-aktif{background:#e6f7ec;color:#1a7f37}
        .badge-akan{background:#e3f2fd;color:#1565c0}
        .badge-expired{background:#fee;color:#c00}
        .badge-pct{background:#f3e5f5;color:#6a1b9a}
        .badge-nom{background:#fff3e0;color:#e65100}
        .badge-unit{background:#e0f2f1;color:#00695c}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <div class="top-bar">
            <h1>Master Tarif Pajak</h1>
            <div>
                <a href="{{ url('/profile') }}" class="btn btn-secondary">Profil</a>
                <a href="{{ route('master.tarif-pajak.create') }}" class="btn btn-primary">+ Tambah Tarif</a>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="GET" class="filter">
            <select name="jenis_pajak_id">
                <option value="">-- Semua Jenis Pajak --</option>
                @foreach ($jenisPajaks as $jp)
                    <option value="{{ $jp->id }}" {{ ($filter['jenis_pajak_id'] ?? '') == $jp->id ? 'selected' : '' }}>
                        {{ $jp->kode_pajak }} — {{ $jp->nama_pajak }}
                    </option>
                @endforeach
            </select>
            <select name="status">
                <option value="">-- Semua Status --</option>
                <option value="AKTIF"       {{ ($filter['status'] ?? '') === 'AKTIF'       ? 'selected' : '' }}>AKTIF</option>
                <option value="AKAN_DATANG" {{ ($filter['status'] ?? '') === 'AKAN_DATANG' ? 'selected' : '' }}>AKAN DATANG</option>
                <option value="KEDALUWARSA" {{ ($filter['status'] ?? '') === 'KEDALUWARSA' ? 'selected' : '' }}>KEDALUWARSA</option>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            @if (!empty($filter['jenis_pajak_id']) || !empty($filter['status']))
                <a href="{{ route('master.tarif-pajak.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <table>
            <thead>
                <tr>
                    <th>Jenis Pajak</th>
                    <th>Jenis Tarif</th>
                    <th>Nilai</th>
                    <th>Masa Berlaku</th>
                    <th>Status</th>
                    <th style="width:100px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tarifs as $t)
                <tr>
                    <td>
                        <strong>{{ $t->jenisPajak->kode_pajak ?? '—' }}</strong><br>
                        <span style="font-size:11px;color:#666">{{ $t->jenisPajak->nama_pajak ?? '—' }}</span>
                    </td>
                    <td>
                        @php
                            $cls = match($t->jenis_tarif) {
                                'PERSENTASE' => 'badge-pct',
                                'NOMINAL' => 'badge-nom',
                                default => 'badge-unit',
                            };
                        @endphp
                        <span class="badge {{ $cls }}">{{ $t->jenis_tarif }}</span>
                    </td>
                    <td><strong>{{ $t->nilai_label }}</strong></td>
                    <td style="font-size:12px">
                        {{ $t->tanggal_mulai?->format('d M Y') }}
                        @if ($t->tanggal_akhir)
                            <br>s/d {{ $t->tanggal_akhir->format('d M Y') }}
                        @else
                            <br><span style="color:#999">tanpa batas akhir</span>
                        @endif
                    </td>
                    <td>
                        @php
                            $statusCls = match($t->status) {
                                'AKTIF' => 'badge-aktif',
                                'AKAN_DATANG' => 'badge-akan',
                                default => 'badge-expired',
                            };
                        @endphp
                        <span class="badge {{ $statusCls }}">{{ $t->status }}</span>
                    </td>
                    <td>
                        <a href="{{ route('master.tarif-pajak.edit', $t) }}" class="btn btn-sm btn-primary">Edit</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center;color:#999;padding:20px">Belum ada tarif.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top:16px;font-size:13px;color:#666">
            Menampilkan {{ $tarifs->firstItem() ?? 0 }}–{{ $tarifs->lastItem() ?? 0 }} dari {{ $tarifs->total() }}
            @if ($tarifs->previousPageUrl()) · <a href="{{ $tarifs->previousPageUrl() }}">← Sebelumnya</a> @endif
            @if ($tarifs->nextPageUrl()) · <a href="{{ $tarifs->nextPageUrl() }}">Berikutnya →</a> @endif
        </div>
    </div>
</div>
</body>
</html>
