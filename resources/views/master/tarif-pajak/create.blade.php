<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Tarif Pajak — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:600px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        h1{font-size:18px;margin-top:0}
        label{display:block;font-size:13px;margin-bottom:4px;color:#444;margin-top:12px}
        input,select,textarea{width:100%;padding:9px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;font-size:14px;font-family:inherit}
        textarea{resize:vertical;min-height:60px}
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
        <h1>Tambah Tarif Pajak</h1>
        @if ($errors->any())
            <div class="alert-error">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('master.tarif-pajak.store') }}">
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
            @error('jenis_pajak_id') <div class="err">{{ $message }}</div> @enderror

            <label>Jenis Tarif</label>
            <select name="jenis_tarif" required>
                <option value="">-- Pilih Jenis Tarif --</option>
                <option value="PERSENTASE" {{ old('jenis_tarif') === 'PERSENTASE' ? 'selected' : '' }}>PERSENTASE (mis. 10 = 10%)</option>
                <option value="NOMINAL"    {{ old('jenis_tarif') === 'NOMINAL'    ? 'selected' : '' }}>NOMINAL (mis. 500000 = Rp 500.000)</option>
                <option value="PER_UNIT"   {{ old('jenis_tarif') === 'PER_UNIT'   ? 'selected' : '' }}>PER_UNIT (per satuan)</option>
            </select>
            @error('jenis_tarif') <div class="err">{{ $message }}</div> @enderror

            <label>Nilai Tarif</label>
            <input type="number" step="0.0001" min="0" name="tarif" value="{{ old('tarif') }}" required>
            <div class="hint">PERSENTASE: isi 10 untuk 10% · NOMINAL: isi angka rupiah · PER_UNIT: isi angka per satuan</div>
            @error('tarif') <div class="err">{{ $message }}</div> @enderror

            <label>Satuan (opsional, khusus PER_UNIT)</label>
            <input type="text" name="satuan" value="{{ old('satuan') }}" placeholder="mis: m2, unit, tiket">
            @error('satuan') <div class="err">{{ $message }}</div> @enderror

            <label>Tanggal Mulai Berlaku</label>
            <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', today()->toDateString()) }}" required>
            @error('tanggal_mulai') <div class="err">{{ $message }}</div> @enderror

            <label>Tanggal Akhir Berlaku (opsional)</label>
            <input type="date" name="tanggal_akhir" value="{{ old('tanggal_akhir') }}">
            <div class="hint">Kosongkan jika berlaku tanpa batas akhir.</div>
            @error('tanggal_akhir') <div class="err">{{ $message }}</div> @enderror

            <label>Keterangan (opsional)</label>
            <textarea name="keterangan">{{ old('keterangan') }}</textarea>
            @error('keterangan') <div class="err">{{ $message }}</div> @enderror

            <button type="submit">Simpan</button>
            <a href="{{ route('master.tarif-pajak.index') }}" class="btn-back">Batal</a>
        </form>
    </div>
</div>
</body>
</html>
