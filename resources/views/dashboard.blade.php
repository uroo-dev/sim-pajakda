@extends('layouts.app')
@section('title', 'Ringkasan')
@section('content')
<section class="dashboard-heading">
    <div><p class="muted">RINGKASAN PENDAFTARAN</p><h1>Selamat datang, {{ auth()->user()->name }}</h1><p class="muted">Kelola data Wajib Pajak dan Objek Pajak sesuai tugas Anda.</p></div>
</section>
<section class="grid grid-4 metric-grid">
    <article class="stat"><div class="label">Wajib Pajak aktif</div><div class="value">{{ number_format($totalWp) }}</div></article>
    <article class="stat"><div class="label">Objek Pajak aktif</div><div class="value">{{ number_format($totalOp) }}</div></article>
    <article class="stat"><div class="label">Billing belum dibayar</div><div class="value">{{ number_format($tagihanBelumBayar) }}</div></article>
    <article class="stat"><div class="label">Jenis Pajak aktif</div><div class="value">{{ number_format($jenisPajaks->count()) }}</div></article>
</section>
<section class="card">
    <h2>Akses cepat</h2>
    <div class="quick-links">
        <a href="{{ route('wajib-pajak.index') }}"><strong>Wajib Pajak</strong><span>Kelola pendaftaran dan verifikasi WP</span></a>
        <a href="{{ route('objek-pajak.index') }}"><strong>Objek Pajak</strong><span>Kelola objek yang terdaftar</span></a>
        @if(auth()->user()->hasRole('SUPER_ADMIN'))
            <a href="{{ route('users.index') }}"><strong>Pengguna</strong><span>Atur akun dan role sistem</span></a>
            <a href="{{ route('master.jenis-pajak.index') }}"><strong>Master Pajak</strong><span>Atur jenis, tarif, wilayah, jatuh tempo, denda, dan target</span></a>
            <a href="{{ route('audit-logs.index') }}"><strong>Audit Log</strong><span>Lihat aktivitas sistem</span></a>
        @endif
    </div>
</section>
@endsection
