@extends('layouts.app')
@section('title', 'Detail Objek Pajak')
@section('content')
<section class="card">
    <div class="top-bar"><div><p class="muted">DATA PENDAFTARAN DAN VERIFIKASI</p><h1>{{ $objekPajak->nama_objek }}</h1></div><span class="badge badge-{{ strtolower($objekPajak->status) }}">{{ str_replace('_', ' ', $objekPajak->status) }}</span></div>
    <div class="detail-grid">
        <div class="detail-item"><span>NOPD</span><strong>{{ $objekPajak->nopd ?? 'Belum diterbitkan' }}</strong></div>
        <div class="detail-item"><span>Wajib Pajak</span><strong>{{ $objekPajak->wajibPajak?->nama_wp }}</strong></div>
        <div class="detail-item"><span>Jenis Pajak</span><strong>{{ $objekPajak->jenisPajak?->nama_pajak }}</strong></div>
        <div class="detail-item"><span>Alamat</span><strong>{{ $objekPajak->alamat_objek }}</strong></div>
        <div class="detail-item"><span>Kelurahan</span><strong>{{ $objekPajak->kelurahan?->nama_kelurahan }}</strong></div>
    </div>
    <div class="actions" style="margin-top: 16px">
        @if(in_array($objekPajak->status, ['DRAFT', 'DITOLAK'], true))<a class="btn btn-secondary" href="{{ route('objek-pajak.edit', $objekPajak) }}">Ubah Data</a><form method="POST" action="{{ route('objek-pajak.submit', $objekPajak) }}">@csrf<button class="btn btn-primary">Ajukan verifikasi</button></form>@endif
        @if(in_array($objekPajak->status, ['DRAFT', 'MENUNGGU_VERIFIKASI'], true))<form method="POST" action="{{ route('objek-pajak.verify', $objekPajak) }}">@csrf<button class="btn btn-success">Verifikasi</button></form><form method="POST" action="{{ route('objek-pajak.reject', $objekPajak) }}">@csrf<input type="hidden" name="alasan" value="Berkas perlu diperbaiki."><button class="btn btn-danger">Tolak</button></form>@endif
        @if($objekPajak->status === 'AKTIF')<a class="btn btn-secondary" href="{{ route('pdf.kartu-nopd', $objekPajak) }}">Cetak kartu NOPD</a><form method="POST" action="{{ route('objek-pajak.nonaktif', $objekPajak) }}">@csrf<input type="hidden" name="alasan" value="Dinonaktifkan oleh petugas."><button class="btn btn-warning">Nonaktifkan</button></form>@endif
        @if($objekPajak->status === 'NONAKTIF')<form method="POST" action="{{ route('objek-pajak.aktifkan', $objekPajak) }}">@csrf<button class="btn btn-success">Aktifkan kembali</button></form>@endif
    </div>
</section>
<section class="card"><h2>Lampiran</h2>
    <form class="workflow-form" method="POST" enctype="multipart/form-data" action="{{ route('objek-pajak.lampiran.upload', $objekPajak) }}">@csrf<div class="grid grid-2"><div class="form-row"><label for="jenis_lampiran">Jenis lampiran</label><input class="form-control" id="jenis_lampiran" name="jenis_lampiran" required></div><div class="form-row"><label for="file">File PDF/JPG/PNG (maks. 5 MB)</label><input class="form-control" type="file" id="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required></div></div><button class="btn btn-primary">Unggah lampiran</button></form>
    <div class="quick-links">@forelse($objekPajak->lampiran as $lampiran)<div class="list-row"><span><strong>{{ $lampiran->jenis_lampiran }}</strong><small>{{ $lampiran->nama_file }}</small></span><form method="POST" action="{{ route('objek-pajak.lampiran.delete', [$objekPajak, $lampiran]) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Hapus</button></form></div>@empty<p class="empty-state">Belum ada lampiran.</p>@endforelse</div>
</section>
@endsection
