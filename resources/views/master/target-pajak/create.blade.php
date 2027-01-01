<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Target Penerimaan — SIM PAJAKDA</title>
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
        .row{display:flex;gap:12px}
        .row>div{flex:1}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <h1>Tambah Target Penerimaan</h1>
        @if ($errors->any())<div class="alert-error">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('master.target-pajak.store') }}">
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

            <div class="row">
                <div>
                    <label>Tahun</label>
                    <input type="number" name="tahun" min="2020" max="2099" value="{{ old('tahun', now()->format('Y')) }}" required placeholder="2026">
                    <div class="hint">4 digit, mis. 2026</div>
                </div>
                <div>
                    <label>Bulan (opsional)</label>
                    <select name="bulan">
                        <option value="">Tahunan (kosongkan)</option>
                        <option value="01" {{ old('bulan') === '01' ? 'selected' : '' }}>01 — Januari</option>
                        <option value="02" {{ old('bulan') === '02' ? 'selected' : '' }}>02 — Februari</option>
                        <option value="03" {{ old('bulan') === '03' ? 'selected' : '' }}>03 — Maret</option>
                        <option value="04" {{ old('bulan') === '04' ? 'selected' : '' }}>04 — April</option>
                        <option value="05" {{ old('bulan') === '05' ? 'selected' : '' }}>05 — Mei</option>
                        <option value="06" {{ old('bulan') === '06' ? 'selected' : '' }}>06 — Juni</option>
                        <option value="07" {{ old('bulan') === '07' ? 'selected' : '' }}>07 — Juli</option>
                        <option value="08" {{ old('bulan') === '08' ? 'selected' : '' }}>08 — Agustus</option>
                        <option value="09" {{ old('bulan') === '09' ? 'selected' : '' }}>09 — September</option>
                        <option value="10" {{ old('bulan') === '10' ? 'selected' : '' }}>10 — Oktober</option>
                        <option value="11" {{ old('bulan') === '11' ? 'selected' : '' }}>11 — November</option>
                        <option value="12" {{ old('bulan') === '12' ? 'selected' : '' }}>12 — Desember</option>
                    </select>
                    <div class="hint">Kosongkan untuk target tahunan</div>
                </div>
            </div>
            @error('kode_periode')<div class="err">{{ $message }}</div>@enderror

            <label>Nilai Target (Rp)</label>
            <input type="number" min="0" step="1" name="target" value="{{ old('target') }}" required placeholder="500000000">
            <div class="hint">Tanpa titik/koma. Contoh: 500000000 untuk Rp 500 juta.</div>
            @error('target')<div class="err">{{ $message }}</div>@enderror

            <button type="submit">Simpan</button>
            <a href="{{ route('master.target-pajak.index') }}" class="btn-back">Batal</a>
        </form>
    </div>
</div>
</body>
</html>
