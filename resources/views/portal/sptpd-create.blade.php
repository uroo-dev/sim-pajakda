@extends('layouts.app')
@section('title', 'Lapor SPTPD')
@section('content')
<section class="card">
    <p class="muted">PELAPORAN PAJAK SELF</p><h1>Lapor SPTPD</h1>
    @if($objekPajaks->isEmpty())
        <p>Belum ada objek pajak aktif dengan jenis pajak SELF untuk akun Anda.</p>
    @else
        <form class="workflow-form" method="POST" action="{{ route('portal.sptpd.store') }}">
            @csrf
            <div class="form-row"><label for="objek_pajak_id">Objek Pajak</label><select class="form-control" id="objek_pajak_id" name="objek_pajak_id" required>@foreach($objekPajaks as $objek)<option value="{{ $objek->id }}" @selected((string) old('objek_pajak_id') === (string) $objek->id)>{{ $objek->nopd }} — {{ $objek->nama_objek }} ({{ $objek->jenisPajak?->nama_pajak }})</option>@endforeach</select></div>
            <div class="grid grid-2">
                <div class="form-row"><label for="tahun">Tahun Pajak</label><input class="form-control" type="number" id="tahun" name="tahun" min="2000" max="2100" value="{{ old('tahun', now()->year) }}" required></div>
                <div class="form-row"><label for="bulan">Bulan (untuk pajak bulanan)</label><select class="form-control" id="bulan" name="bulan"><option value="">Tahunan</option>@for($month=1;$month<=12;$month++)<option value="{{ $month }}" @selected((int) old('bulan', now()->month) === $month)>{{ $month }}</option>@endfor</select></div>
            </div>
            <div class="form-row"><label for="dasar_pengenaan">Dasar Pengenaan Pajak</label><input class="form-control" type="number" step="0.01" min="0" id="dasar_pengenaan" name="dasar_pengenaan" value="{{ old('dasar_pengenaan', 0) }}" required></div>
            <div class="form-row"><label for="jenis_laporan">Jenis Laporan</label><select class="form-control" id="jenis_laporan" name="jenis_laporan"><option value="NORMAL">Normal</option><option value="NIHIL">Nihil</option></select></div>
            <button class="btn btn-primary" type="submit">Kirim Laporan</button>
        </form>
    @endif
</section>
@endsection
