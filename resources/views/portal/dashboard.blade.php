@extends('layouts.app')
@section('title', 'Portal Wajib Pajak')
@section('content')
<section class="dashboard-heading">
    <div><p class="muted">PORTAL WAJIB PAJAK</p><h1>Selamat datang, {{ auth()->user()->name }}</h1><p class="muted">Lihat data pajak dan layanan milik Anda.</p></div>
    @if (! auth()->user()->wajibPajak)<a class="btn btn-primary" href="{{ route('portal.register-wp') }}">Daftar sebagai Wajib Pajak</a>@endif
</section>
<section class="grid grid-4 metric-grid">
    <article class="stat"><div class="label">Objek aktif</div><div class="value">{{ $objekAktif }}</div></article>
    <article class="stat"><div class="label">SPTPD dilaporkan</div><div class="value">{{ $sptpdCount }}</div></article>
    <article class="stat"><div class="label">Tagihan belum dibayar</div><div class="value">{{ $tagihanBelumBayar }}</div></article>
    <article class="stat"><div class="label">Pembayaran berhasil</div><div class="value">{{ $pembayaranCount }}</div></article>
</section>
<section class="card">
    <h2>Layanan Anda</h2>
    <div class="quick-links">
        <a href="{{ route('portal.objek-pajak.index') }}"><strong>Objek Pajak</strong><span>Lihat objek yang terdaftar</span></a>
        <a href="{{ route('portal.sptpd.index') }}"><strong>SPTPD</strong><span>Lihat dan laporkan pajak SELF</span></a>
        <a href="{{ route('portal.ketetapan.index') }}"><strong>Ketetapan Pajak</strong><span>{{ $ketetapanCount }} dokumen</span></a>
        <a href="{{ route('portal.billing.index') }}"><strong>Billing</strong><span>Lihat tagihan pajak Anda</span></a>
        <a href="{{ route('portal.pembayaran.index') }}"><strong>Riwayat Pembayaran</strong><span>Lihat bukti pembayaran</span></a>
    </div>
</section>
@endsection
