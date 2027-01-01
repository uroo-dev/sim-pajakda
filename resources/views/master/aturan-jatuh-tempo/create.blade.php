<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Aturan Jatuh Tempo — SIM PAJAKDA</title>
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
        <h1>Tambah Aturan Jatuh Tempo</h1>
        @if ($errors->any())<div class="alert-error">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('master.aturan-jatuh-tempo.store') }}">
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

            <label>Tipe Aturan</label>
            <select name="tipe_aturan" id="tipe_aturan" required onchange="toggleFields()">
                <option value="">-- Pilih Tipe --</option>
                <option value="HARI_SETELAH_PERIODE" {{ old('tipe_aturan') === 'HARI_SETELAH_PERIODE' ? 'selected' : '' }}>HARI_SETELAH_PERIODE</option>
                <option value="HARI_SETELAH_TERBIT"  {{ old('tipe_aturan') === 'HARI_SETELAH_TERBIT'  ? 'selected' : '' }}>HARI_SETELAH_TERBIT</option>
                <option value="TANGGAL_TETAP"        {{ old('tipe_aturan') === 'TANGGAL_TETAP'        ? 'selected' : '' }}>TANGGAL_TETAP</option>
            </select>
            @error('tipe_aturan')<div class="err">{{ $message }}</div>@enderror

            <div id="field-jumlah-hari">
                <label>Jumlah Hari</label>
                <input type="number" name="jumlah_hari" value="{{ old('jumlah_hari') }}" min="1" max="365">
                <div class="hint">Untuk HARI_SETELAH_PERIODE / HARI_SETELAH_TERBIT</div>
                @error('jumlah_hari')<div class="err">{{ $message }}</div>@enderror
            </div>

            <div id="field-tanggal-jatuh-tempo">
                <label>Tanggal Jatuh Tempo (1–31)</label>
                <input type="number" name="tanggal_jatuh_tempo" value="{{ old('tanggal_jatuh_tempo') }}" min="1" max="31">
                @error('tanggal_jatuh_tempo')<div class="err">{{ $message }}</div>@enderror
            </div>

            <div id="field-pergeseran-bulan">
                <label>Pergeseran Bulan</label>
                <input type="number" name="pergeseran_bulan" value="{{ old('pergeseran_bulan', 1) }}" min="0" max="12">
                <div class="hint">Untuk TANGGAL_TETAP — berapa bulan setelah periode berakhir</div>
                @error('pergeseran_bulan')<div class="err">{{ $message }}</div>@enderror
            </div>

            <label>Tanggal Mulai Berlaku</label>
            <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', today()->toDateString()) }}" required>
            @error('tanggal_mulai')<div class="err">{{ $message }}</div>@enderror

            <label>Tanggal Akhir (opsional)</label>
            <input type="date" name="tanggal_akhir" value="{{ old('tanggal_akhir') }}">
            @error('tanggal_akhir')<div class="err">{{ $message }}</div>@enderror

            <button type="submit">Simpan</button>
            <a href="{{ route('master.aturan-jatuh-tempo.index') }}" class="btn-back">Batal</a>
        </form>
    </div>
</div>
<script>
function toggleFields() {
    const t = document.getElementById('tipe_aturan').value;
    document.getElementById('field-jumlah-hari').style.display = (t === 'HARI_SETELAH_PERIODE' || t === 'HARI_SETELAH_TERBIT') ? 'block' : 'none';
    document.getElementById('field-tanggal-jatuh-tempo').style.display = (t === 'TANGGAL_TETAP') ? 'block' : 'none';
    document.getElementById('field-pergeseran-bulan').style.display = (t === 'TANGGAL_TETAP') ? 'block' : 'none';
}
toggleFields();
</script>
</body>
</html>
