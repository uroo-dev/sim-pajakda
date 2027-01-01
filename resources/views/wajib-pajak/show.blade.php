<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail WP — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:900px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08);margin-bottom:16px}
        h1{font-size:20px;margin:0}
        h2{font-size:15px;margin:0 0 12px;color:#333}
        table{width:100%;border-collapse:collapse;font-size:14px}
        td{padding:8px 4px;border-bottom:1px solid #eee;vertical-align:top}
        td:first-child{color:#666;width:200px}
        .btn{padding:6px 12px;border:0;border-radius:4px;cursor:pointer;font-size:13px;text-decoration:none;display:inline-block;color:#fff}
        .btn-primary{background:#1e88e5}.btn-secondary{background:#666}.btn-danger{background:#e53935}.btn-sm{padding:4px 8px;font-size:12px}
        .alert{padding:10px;border-radius:4px;margin-top:16px;font-size:13px}
        .alert-success{background:#e6f7ec;color:#1a7f37}.alert-error{background:#fee;color:#c00}
        .badge{padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600}
        .badge-draft{background:#e3f2fd;color:#1565c0}.badge-menunggu{background:#fff3e0;color:#e65100}
        .badge-aktif{background:#e6f7ec;color:#1a7f37}.badge-ditolak{background:#fee;color:#c00}
        .badge-nonaktif{background:#eee;color:#666}
        .top-bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}
        .form-inline{display:inline}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <div class="top-bar">
            <h1>{{ $wp->nama_wp }} <span class="badge badge-{{ strtolower(str_replace('_', '', $wp->status)) }}">{{ $wp->status_label }}</span></h1>
            <div>
                <a href="{{ route('wajib-pajak.index') }}" class="btn btn-secondary">← Daftar</a>
                @if (in_array($wp->status, ['DRAFT', 'DITOLAK']) && auth()->user()->hasPermission('wp.kelola'))
                    <a href="{{ route('wajib-pajak.edit', $wp) }}" class="btn btn-primary">Edit</a>
                @endif
            </div>
        </div>

        @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif

        <table>
            <tr><td>NPWPD</td><td><strong>{{ $wp->npwpd ?? '— (terbit saat verifikasi)' }}</strong></td></tr>
            <tr><td>Jenis WP</td><td>{{ $wp->jenis_wp }}</td></tr>
            <tr><td>Nama WP</td><td>{{ $wp->nama_wp }}</td></tr>
            <tr><td>Nama Penanggung Jawab</td><td>{{ $wp->nama_penanggung_jawab ?? '—' }}</td></tr>
            <tr><td>NIK</td><td>{{ $wp->nik_masked }}</td></tr>
            <tr><td>NIB</td><td>{{ $wp->nib ?? '—' }}</td></tr>
            <tr><td>NPWP</td><td>{{ $wp->npwp ?? '—' }}</td></tr>
            <tr><td>Alamat</td><td>{{ $wp->alamat }}</td></tr>
            <tr><td>Kelurahan / Kecamatan</td><td>{{ $wp->kelurahan->nama_kelurahan ?? '—' }} / {{ $wp->kelurahan->kecamatan->nama_kecamatan ?? '—' }}</td></tr>
            <tr><td>Kode Pos</td><td>{{ $wp->kode_pos ?? '—' }}</td></tr>
            <tr><td>No HP</td><td>{{ $wp->no_hp }}</td></tr>
            <tr><td>Email</td><td>{{ $wp->email ?? '—' }}</td></tr>
            <tr><td>Tanggal Pendaftaran</td><td>{{ $wp->tanggal_pendaftaran?->format('d M Y H:i') ?? '—' }}</td></tr>
            <tr><td>Tanggal Verifikasi</td><td>{{ $wp->tanggal_verifikasi?->format('d M Y H:i') ?? '—' }}</td></tr>
            <tr><td>Tanggal Aktivasi</td><td>{{ $wp->tanggal_aktivasi?->format('d M Y') ?? '—' }}</td></tr>
            <tr><td>Didaftarkan oleh</td><td>{{ $wp->creator->name ?? '—' }}</td></tr>
            <tr><td>Diverifikasi oleh</td><td>{{ $wp->verifier->name ?? '—' }}</td></tr>
            @if ($wp->alasan_penolakan)
                <tr><td>Alasan Penolakan</td><td style="color:#c00">{{ $wp->alasan_penolakan }}</td></tr>
            @endif
            @if ($wp->alasan_nonaktif)
                <tr><td>Alasan Nonaktif</td><td>{{ $wp->alasan_nonaktif }}</td></tr>
            @endif
        </table>
        <div class="actions" style="margin-top:16px">
            @if($wp->npwpd && auth()->user()->hasPermission('wp.lihat'))<a class="btn btn-primary" target="_blank" href="{{ route('pdf.kartu-npwpd',$wp) }}">Cetak kartu NPWPD</a>@endif
            @if(auth()->user()->hasPermission('op.lihat'))<a class="btn btn-secondary" href="{{ route('objek-pajak.index',['wajib_pajak_id'=>$wp->id]) }}">Lihat objek pajak</a>@endif
            @if(auth()->user()->hasPermission('op.kelola') && $wp->status==='AKTIF')<a class="btn btn-success" href="{{ route('objek-pajak.create',['wajib_pajak_id'=>$wp->id]) }}">Tambah objek pajak</a>@endif
            @if(in_array($wp->status,['DRAFT','DITOLAK'],true) && auth()->user()->hasPermission('wp.kelola'))<form method="POST" action="{{ route('wajib-pajak.submit',$wp) }}">@csrf<button class="btn btn-primary">Ajukan verifikasi</button></form>@endif
            @if($wp->status==='MENUNGGU_VERIFIKASI' && auth()->user()->hasPermission('wp.verifikasi'))<form method="POST" action="{{ route('wajib-pajak.verify',$wp) }}">@csrf<button class="btn btn-success">Verifikasi dan terbitkan NPWPD</button></form><form method="POST" action="{{ route('wajib-pajak.reject',$wp) }}">@csrf<input type="hidden" name="alasan" value="Data perlu diperbaiki"><button class="btn btn-danger">Tolak</button></form>@endif
            @if($wp->status==='AKTIF' && auth()->user()->hasPermission('wp.kelola'))<form method="POST" action="{{ route('wajib-pajak.nonaktif',$wp) }}">@csrf<input type="hidden" name="alasan" value="Permintaan penonaktifan"><button class="btn btn-warning">Nonaktifkan</button></form>@endif
            @if($wp->status==='NONAKTIF' && auth()->user()->hasPermission('wp.kelola'))<form method="POST" action="{{ route('wajib-pajak.aktifkan',$wp) }}">@csrf<button class="btn btn-success">Aktifkan kembali</button></form>@endif
        </div>
    </div>

    <div class="card">
        <h2>Lampiran ({{ $wp->lampirans->count() }})</h2>
        @if ($wp->lampirans->isEmpty())
            <p style="color:#999;font-size:13px">Belum ada lampiran.</p>
        @else
            <table>
                <thead><tr style="background:#f9fafb"><th style="padding:8px;text-align:left;font-size:12px">Jenis</th><th style="padding:8px;text-align:left;font-size:12px">File</th><th style="padding:8px;text-align:left;font-size:12px">Ukuran</th><th></th></tr></thead>
                <tbody>
                @foreach ($wp->lampirans as $l)
                    <tr>
                        <td>{{ $l->jenis_lampiran }}</td>
                        <td>{{ $l->nama_file }}</td>
                        <td>{{ number_format($l->ukuran_file / 1024, 1) }} KB</td>
                        <td>
                            @if(auth()->user()->hasPermission('wp.kelola'))
                                <form action="{{ route('wajib-pajak.lampiran.delete', [$wp, $l]) }}" method="POST" class="form-inline">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif

        @if(auth()->user()->hasPermission('wp.kelola'))
        <form method="POST" action="{{ route('wajib-pajak.lampiran.upload', $wp) }}" enctype="multipart/form-data" style="margin-top:16px;padding-top:16px;border-top:1px solid #eee">
            @csrf
            <label style="display:block;font-size:13px;margin-bottom:4px;color:#444">Unggah Lampiran Baru (JPG/PNG/PDF, max 5 MB)</label>
            <div style="display:flex;gap:8px;align-items:center">
                <select name="jenis_lampiran" required style="padding:8px;border:1px solid #ccc;border-radius:4px">
                    <option value="">-- Jenis --</option>
                    <option value="KTP">KTP</option>
                    <option value="AKTA">Akta Pendirian</option>
                    <option value="IZIN">Surat Izin</option>
                    <option value="NPWP">NPWP</option>
                    <option value="NIB">NIB</option>
                    <option value="LAINNYA">Lainnya</option>
                </select>
                <input type="file" name="file" required style="flex:1">
                <button type="submit" class="btn btn-primary">Unggah</button>
            </div>
        </form>
        @endif
    </div>

    <div class="card">
        <h2>Riwayat Status</h2>
        @if ($wp->riwayatStatus->isEmpty())
            <p style="color:#999;font-size:13px">Belum ada perubahan status.</p>
        @else
            <table>
                <thead><tr style="background:#f9fafb"><th style="padding:8px;text-align:left;font-size:12px">Waktu</th><th style="padding:8px;text-align:left;font-size:12px">Dari</th><th style="padding:8px;text-align:left;font-size:12px">Ke</th><th style="padding:8px;text-align:left;font-size:12px">Oleh</th><th style="padding:8px;text-align:left;font-size:12px">Alasan</th></tr></thead>
                <tbody>
                @foreach ($wp->riwayatStatus as $r)
                    <tr>
                        <td style="font-size:12px">{{ $r->created_at?->format('d M Y H:i') }}</td>
                        <td>{{ $r->status_sebelumnya ?? '—' }}</td>
                        <td><strong>{{ $r->status_baru }}</strong></td>
                        <td>{{ $r->pengubah->name ?? '—' }}</td>
                        <td style="font-size:12px">{{ $r->alasan ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
</body>
</html>
