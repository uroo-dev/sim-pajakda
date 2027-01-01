<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Jenis Pajak — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:560px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        h1{font-size:18px;margin-top:0}
        label{display:block;font-size:13px;margin-bottom:4px;color:#444;margin-top:12px}
        input,select,textarea{width:100%;padding:9px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;font-size:14px;font-family:inherit}
        textarea{resize:vertical;min-height:70px}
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
        <h1>Tambah Jenis Pajak</h1>
        @if ($errors->any())
            <div class="alert-error">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('master.jenis-pajak.store') }}">
            @csrf

            <label>Kode Pajak</label>
            <input type="text" name="kode_pajak" value="{{ old('kode_pajak') }}" required placeholder="mis: PBJT-MAKMIN" style="text-transform:uppercase">
            <div class="hint">Huruf besar, angka, dash (-), underscore (_). Maks 30 karakter.</div>
            @error('kode_pajak') <div class="err">{{ $message }}</div> @enderror

            <label>Nama Pajak</label>
            <input type="text" name="nama_pajak" value="{{ old('nama_pajak') }}" required placeholder="mis: PBJT Makanan dan/atau Minuman">
            @error('nama_pajak') <div class="err">{{ $message }}</div> @enderror

            <label>Metode Penetapan</label>
            <select name="metode_penetapan" required>
                <option value="">-- Pilih Metode --</option>
                <option value="SELF"     {{ old('metode_penetapan') === 'SELF'     ? 'selected' : '' }}>SELF (dilaporkan WP)</option>
                <option value="OFFICIAL" {{ old('metode_penetapan') === 'OFFICIAL' ? 'selected' : '' }}>OFFICIAL (ditetapkan petugas)</option>
            </select>
            @error('metode_penetapan') <div class="err">{{ $message }}</div> @enderror

            <label>Periode</label>
            <select name="periode" required>
                <option value="">-- Pilih Periode --</option>
                <option value="BULANAN"    {{ old('periode') === 'BULANAN'    ? 'selected' : '' }}>BULANAN</option>
                <option value="TAHUNAN"    {{ old('periode') === 'TAHUNAN'    ? 'selected' : '' }}>TAHUNAN</option>
                <option value="INSIDENTAL" {{ old('periode') === 'INSIDENTAL' ? 'selected' : '' }}>INSIDENTAL</option>
            </select>
            @error('periode') <div class="err">{{ $message }}</div> @enderror

            <label>Dasar Pengenaan (opsional)</label>
            <textarea name="dasar_pengenaan" placeholder="mis: Omzet/jumlah yang dibayarkan konsumen">{{ old('dasar_pengenaan') }}</textarea>
            @error('dasar_pengenaan') <div class="err">{{ $message }}</div> @enderror

            <button type="submit">Simpan</button>
            <a href="{{ route('master.jenis-pajak.index') }}" class="btn-back">Batal</a>
        </form>
    </div>
</div>
</body>
</html>
