<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Wajib Pajak — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:1250px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        .top-bar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
        h1{font-size:20px;margin:0}
        table{width:100%;border-collapse:collapse;font-size:13px;margin-top:16px}
        th,td{padding:9px 10px;border-bottom:1px solid #eee;text-align:left;vertical-align:top}
        th{background:#f9fafb;font-weight:600;font-size:12px;color:#555}
        .btn{padding:6px 12px;border:0;border-radius:4px;cursor:pointer;font-size:13px;text-decoration:none;display:inline-block;color:#fff}
        .btn-primary{background:#1e88e5}.btn-secondary{background:#666}.btn-sm{padding:4px 8px;font-size:12px}
        .alert{padding:10px;border-radius:4px;margin-top:16px;font-size:13px}
        .alert-success{background:#e6f7ec;color:#1a7f37}.alert-error{background:#fee;color:#c00}
        .filter{display:flex;gap:8px;margin-top:16px;align-items:center;flex-wrap:wrap}
        .filter select,.filter input{padding:8px 10px;border:1px solid #ccc;border-radius:4px;font-size:14px}
        .filter input{flex:1;max-width:400px}
        .badge{padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600}
        .badge-draft{background:#e3f2fd;color:#1565c0}
        .badge-menunggu{background:#fff3e0;color:#e65100}
        .badge-aktif{background:#e6f7ec;color:#1a7f37}
        .badge-ditolak{background:#fee;color:#c00}
        .badge-nonaktif{background:#eee;color:#666}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <div class="top-bar">
            <h1>Wajib Pajak</h1>
            <div>
                <a href="{{ route('profile') }}" class="btn btn-secondary">Profil</a>
                @if(auth()->user()->hasPermission('wp.kelola'))
                    <a href="{{ route('wajib-pajak.create') }}" class="btn btn-primary">Daftarkan WP</a>
                @elseif(!auth()->user()->wajibPajak)
                    <a href="{{ route('portal.register-wp') }}" class="btn btn-primary">Daftarkan wajib pajak saya</a>
                @endif
            </div>
        </div>

        @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif

        <form method="GET" class="filter">
            <input type="text" name="search" value="{{ $filter['search'] ?? '' }}" placeholder="Cari NPWPD, NIK (16 digit), nama, no HP...">
            <select name="status">
                <option value="">-- Semua Status --</option>
                @foreach (['DRAFT','MENUNGGU_VERIFIKASI','AKTIF','DITOLAK','NONAKTIF'] as $s)
                    <option value="{{ $s }}" {{ ($filter['status'] ?? '') === $s ? 'selected' : '' }}>{{ $s }}</option>
                @endforeach
            </select>
            <select name="jenis_wp">
                <option value="">-- Semua Jenis --</option>
                <option value="ORANG_PRIBADI" {{ ($filter['jenis_wp'] ?? '') === 'ORANG_PRIBADI' ? 'selected' : '' }}>Orang Pribadi</option>
                <option value="BADAN" {{ ($filter['jenis_wp'] ?? '') === 'BADAN' ? 'selected' : '' }}>Badan</option>
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
            @if (array_filter($filter))
                <a href="{{ route('wajib-pajak.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <table>
            <thead>
                <tr>
                    <th>NPWPD</th>
                    <th>Nama</th>
                    <th>Jenis</th>
                    <th>NIK / NIB</th>
                    <th>No HP</th>
                    <th>Kelurahan</th>
                    <th>Status</th>
                    <th style="width:120px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($wajibPajaks as $wp)
                <tr>
                    <td><strong>{{ $wp->npwpd ?? '—' }}</strong></td>
                    <td>{{ $wp->nama_wp }}</td>
                    <td>{{ $wp->jenis_wp }}</td>
                    <td style="font-size:12px">
                        @if ($wp->nik_masked !== '—')
                            {{ $wp->nik_masked }}
                        @elseif ($wp->nib)
                            NIB: {{ $wp->nib }}
                        @elseif ($wp->npwp)
                            NPWP: {{ $wp->npwp }}
                        @endif
                    </td>
                    <td>{{ $wp->no_hp }}</td>
                    <td style="font-size:12px">{{ $wp->kelurahan->nama_kelurahan ?? '—' }}</td>
                    <td>
                        @php
                            $cls = match($wp->status) {
                                'DRAFT' => 'badge-draft',
                                'MENUNGGU_VERIFIKASI' => 'badge-menunggu',
                                'AKTIF' => 'badge-aktif',
                                'DITOLAK' => 'badge-ditolak',
                                'NONAKTIF' => 'badge-nonaktif',
                                default => '',
                            };
                        @endphp
                        <span class="badge {{ $cls }}">{{ $wp->status_label }}</span>
                    </td>
                    <td>
                        <a href="{{ route('wajib-pajak.show', $wp) }}" class="btn btn-sm btn-primary">Detail</a>
                        @if (in_array($wp->status, ['DRAFT', 'DITOLAK']))
                            <a href="{{ route('wajib-pajak.edit', $wp) }}" class="btn btn-sm btn-secondary">Edit</a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" style="text-align:center;color:#999;padding:20px">Belum ada Wajib Pajak.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top:16px;font-size:13px;color:#666">
            Menampilkan {{ $wajibPajaks->firstItem() ?? 0 }}–{{ $wajibPajaks->lastItem() ?? 0 }} dari {{ $wajibPajaks->total() }}
            @if ($wajibPajaks->previousPageUrl()) · <a href="{{ $wajibPajaks->previousPageUrl() }}">← Sebelumnya</a> @endif
            @if ($wajibPajaks->nextPageUrl()) · <a href="{{ $wajibPajaks->nextPageUrl() }}">Berikutnya →</a> @endif
        </div>
    </div>
</div>
</body>
</html>
