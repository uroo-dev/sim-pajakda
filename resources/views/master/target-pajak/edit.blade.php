<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Target Penerimaan — SIM PAJAKDA</title>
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
        <h1>Edit Target Penerimaan</h1>
        @if ($errors->any())<div class="alert-error">{{ $errors->first() }}</div>@endif

        @php
            $parts = explode('-', $target->kode_periode);
            $curTahun = $parts[0];
            $curBulan = $parts[1] ?? '';
        @endphp

        <form method="POST" action="{{ route('master.target-pajak.update', $target) }}">
            @csrf
            @method('PUT')

            <label>Jenis Pajak</label>
            <select name="jenis_pajak_id" required>
                @foreach ($jenisPajaks as $jp)
                    <option value="{{ $jp->id }}" {{ old('jenis_pajak_id', $target->jenis_pajak_id) == $jp->id ? 'selected' : '' }}>
                        {{ $jp->kode_pajak }} — {{ $jp->nama_pajak }}
                    </option>
                @endforeach
            </select>

            <div class="row">
                <div>
                    <label>Tahun</label>
                    <input type="number" name="tahun" min="2020" max="2099" value="{{ old('tahun', $curTahun) }}" required>
                </div>
                <div>
                    <label>Bulan (opsional)</label>
                    <select name="bulan">
                        <option value="">Tahunan (kosongkan)</option>
                        @foreach (['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'] as $kode => $nama)
                            <option value="{{ $kode }}" {{ old('bulan', $curBulan) === $kode ? 'selected' : '' }}>{{ $kode }} — {{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @error('kode_periode')<div class="err">{{ $message }}</div>@enderror

            <label>Nilai Target (Rp)</label>
            <input type="number" min="0" step="1" name="target" value="{{ old('target', (float) $target->target) }}" required>
            @error('target')<div class="err">{{ $message }}</div>@enderror

            <button type="submit">Simpan Perubahan</button>
            <a href="{{ route('master.target-pajak.index') }}" class="btn-back">Batal</a>
        </form>
    </div>
</div>
</body>
</html>
