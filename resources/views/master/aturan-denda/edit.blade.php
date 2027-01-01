<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Aturan Denda — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:600px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        h1{font-size:18px;margin-top:0}
        label{display:block;font-size:13px;margin-bottom:4px;color:#444;margin-top:12px}
        input,select{width:100%;padding:9px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;font-size:14px}
        button{padding:10px 16px;background:#1e88e5;color:#fff;border:0;border-radius:4px;cursor:pointer;margin-top:16px;font-size:14px}
        .btn-back{background:#666;padding:10px 16px;color:#fff;border:0;border-radius:4px;text-decoration:none;display:inline-block;margin-top:16px;margin-left:8px;font-size:14px}
        .err{color:#c00;font-size:12px;margin-top:4px}
        .alert-error{background:#fee;color:#c00;padding:10px;border-radius:4px;margin-bottom:16px;font-size:13px}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <h1>Edit Aturan Denda</h1>
        @if ($errors->any())<div class="alert-error">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('master.aturan-denda.update', $aturan) }}">
            @csrf
            @method('PUT')

            <label>Jenis Pajak</label>
            <select name="jenis_pajak_id" required>
                @foreach ($jenisPajaks as $jp)
                    <option value="{{ $jp->id }}" {{ old('jenis_pajak_id', $aturan->jenis_pajak_id) == $jp->id ? 'selected' : '' }}>
                        {{ $jp->kode_pajak }} — {{ $jp->nama_pajak }}
                    </option>
                @endforeach
            </select>

            <label>Persentase per Bulan (%)</label>
            <input type="number" step="0.0001" min="0" max="100" name="persentase_per_bulan" value="{{ old('persentase_per_bulan', (float) $aturan->persentase_per_bulan) }}" required>

            <label>Batas Maksimal Persentase (%)</label>
            <input type="number" step="0.0001" min="0" max="100" name="batas_maksimal_persentase" value="{{ old('batas_maksimal_persentase', $aturan->batas_maksimal_persentase ? (float) $aturan->batas_maksimal_persentase : '') }}">

            <label>Batas Maksimal Nominal</label>
            <input type="number" step="0.01" min="0" name="batas_maksimal_nominal" value="{{ old('batas_maksimal_nominal', $aturan->batas_maksimal_nominal ? (float) $aturan->batas_maksimal_nominal : '') }}">

            <label>Masa Tenggang (hari)</label>
            <input type="number" min="0" max="365" name="masa_tenggang_hari" value="{{ old('masa_tenggang_hari', $aturan->masa_tenggang_hari) }}" required>

            <label>Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $aturan->tanggal_mulai?->toDateString()) }}" required>

            <label>Tanggal Akhir</label>
            <input type="date" name="tanggal_akhir" value="{{ old('tanggal_akhir', $aturan->tanggal_akhir?->toDateString()) }}">

            <button type="submit">Simpan Perubahan</button>
            <a href="{{ route('master.aturan-denda.index') }}" class="btn-back">Batal</a>
        </form>
    </div>
</div>
</body>
</html>
