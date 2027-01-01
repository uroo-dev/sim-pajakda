<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Aturan Denda — SIM PAJAKDA</title>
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
        .hint{font-size:11px;color:#999;margin-top:2px}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <h1>Tambah Aturan Denda</h1>
        @if ($errors->any())<div class="alert-error">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('master.aturan-denda.store') }}">
            @csrf

            <label>Jenis Pajak</label>
            <select name="jenis_pajak_id" required>
                <option value="">-- Pilih Jenis Pajak --</option>
                @foreach ($jenisPajaks as $jp)
                    <option value="{{ $jp->id }}" {{ old('jenis_pajak_id') == $jp->id ? 'selected' : '' }}>
                        {{ $jp->kode_pajak }} — {{ $jp->nama_pajak }}
                    </option>
                @endforeach
            </select>
            @error('jenis_pajak_id')<div class="err">{{ $message }}</div>@enderror

            <label>Persentase per Bulan (%)</label>
            <input type="number" step="0.0001" min="0" max="100" name="persentase_per_bulan" value="{{ old('persentase_per_bulan', 2) }}" required>
            <div class="hint">Misal: 2 = 2% per bulan keterlambatan</div>
            @error('persentase_per_bulan')<div class="err">{{ $message }}</div>@enderror

            <label>Batas Maksimal Persentase (%) — opsional</label>
            <input type="number" step="0.0001" min="0" max="100" name="batas_maksimal_persentase" value="{{ old('batas_maksimal_persentase', 24) }}">
            <div class="hint">Misal: 24 = denda maksimal 24% (harus >= persentase per bulan)</div>
            @error('batas_maksimal_persentase')<div class="err">{{ $message }}</div>@enderror

            <label>Batas Maksimal Nominal (Rp) — opsional</label>
            <input type="number" step="0.01" min="0" name="batas_maksimal_nominal" value="{{ old('batas_maksimal_nominal') }}">
            @error('batas_maksimal_nominal')<div class="err">{{ $message }}</div>@enderror

            <label>Masa Tenggang (hari)</label>
            <input type="number" min="0" max="365" name="masa_tenggang_hari" value="{{ old('masa_tenggang_hari', 0) }}" required>
            <div class="hint">Jumlah hari setelah jatuh tempo sebelum denda mulai dihitung</div>
            @error('masa_tenggang_hari')<div class="err">{{ $message }}</div>@enderror

            <label>Tanggal Mulai Berlaku</label>
            <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', today()->toDateString()) }}" required>
            @error('tanggal_mulai')<div class="err">{{ $message }}</div>@enderror

            <label>Tanggal Akhir (opsional)</label>
            <input type="date" name="tanggal_akhir" value="{{ old('tanggal_akhir') }}">
            @error('tanggal_akhir')<div class="err">{{ $message }}</div>@enderror

            <button type="submit">Simpan</button>
            <a href="{{ route('master.aturan-denda.index') }}" class="btn-back">Batal</a>
        </form>
    </div>
</div>
</body>
</html>
