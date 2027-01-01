@extends('layouts.app')
@section('title', $title)
@section('content')
<section class="card">
    <div class="top-bar"><div><p class="muted">PORTAL WAJIB PAJAK</p><h1>{{ $title }}</h1></div>@isset($createRoute)<a class="btn btn-primary" href="{{ route($createRoute) }}">Laporkan SPTPD</a>@endisset</div>
    <div class="table-wrap">
        <table>
            <thead><tr>@foreach($fields as $label)<th>{{ $label }}</th>@endforeach<th>Aksi</th></tr></thead>
            <tbody>
                @forelse($records as $record)
                    <tr>
                        @foreach($fields as $field => $label)<td>{{ $record->{$field} ?? '—' }}</td>@endforeach
                        <td>@isset($detailRoute)<a href="{{ route($detailRoute, $record) }}">Lihat detail</a>@else—@endisset</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($fields) + 1 }}">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $records->links() }}</div>
</section>
@endsection
