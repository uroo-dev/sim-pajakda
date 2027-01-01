@extends('layouts.app')
@section('title', $title)
@section('content')
<section class="card">
    <p class="muted">PORTAL WAJIB PAJAK</p><h1>{{ $title }}</h1>
    <div class="detail-grid">
        @foreach($fields as $field => $label)
            <div class="detail-item"><span>{{ $label }}</span><strong>{{ $record->{$field} ?? '—' }}</strong></div>
        @endforeach
    </div>
    <div class="actions" style="margin-top: 20px">
        @if($record instanceof \App\Models\Sptpd && $record->nomor_sptpd)<a class="btn btn-secondary" href="{{ route('pdf.sptpd', $record) }}">Cetak SPTPD</a>@endif
        @if($record instanceof \App\Models\KetetapanPajak && $record->nomor_ketetapan)<a class="btn btn-secondary" href="{{ route('pdf.ketetapan', $record) }}">Cetak Ketetapan</a>@endif
        @if($record instanceof \App\Models\Billing && $record->kode_billing)<a class="btn btn-secondary" href="{{ route('pdf.billing', $record) }}">Cetak Billing</a>@endif
        @if($record instanceof \App\Models\Pembayaran && $record->nomor_sts)<a class="btn btn-secondary" href="{{ route('pdf.pembayaran', $record) }}">Cetak Bukti</a>@endif
        <a href="{{ url()->previous() }}">Kembali</a>
    </div>
</section>
@endsection
