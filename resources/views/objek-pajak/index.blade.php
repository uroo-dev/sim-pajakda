@extends('layouts.app')
@section('title', 'Objek Pajak')
@section('content')
<section class="card">
    <div class="top-bar"><div><p class="muted">PENDAFTARAN DAN VERIFIKASI</p><h1>Objek Pajak</h1></div><a class="btn btn-primary" href="{{ route('objek-pajak.create') }}">Daftarkan OP</a></div>
    <div class="table-wrap"><table><thead><tr><th>NOPD</th><th>Objek</th><th>Wajib Pajak</th><th>Jenis Pajak</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse($objekPajaks as $objekPajak)<tr><td>{{ $objekPajak->nopd ?? '—' }}</td><td>{{ $objekPajak->nama_objek }}</td><td>{{ $objekPajak->wajibPajak?->nama_wp }}</td><td>{{ $objekPajak->jenisPajak?->nama_pajak }}</td><td>{{ $objekPajak->status }}</td><td><a href="{{ route('objek-pajak.show', $objekPajak) }}">Detail</a></td></tr>@empty<tr><td colspan="6">Belum ada objek pajak.</td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $objekPajaks->links() }}</div>
</section>
@endsection
