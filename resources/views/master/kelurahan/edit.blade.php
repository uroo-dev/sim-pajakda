<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Kelurahan — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:520px;margin:auto}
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
        <h1>Edit Kelurahan: {{ $kelurahan->nama_kelurahan }}</h1>
        @if ($errors->any())
            <div class="alert-error">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('master.kelurahan.update', $kelurahan) }}">
            @csrf
            @method('PUT')

            <label>Kecamatan</label>
            <select name="kecamatan_id" required>
                @foreach ($kecamatans as $kec)
                    <option value="{{ $kec->id }}" {{ old('kecamatan_id', $kelurahan->kecamatan_id) == $kec->id ? 'selected' : '' }}>
                        {{ $kec->kode_kecamatan }} — {{ $kec->nama_kecamatan }}
                    </option>
                @endforeach
            </select>
            @error('kecamatan_id') <div class="err">{{ $message }}</div> @enderror

            <label>Kode Kelurahan</label>
            <input type="text" name="kode_kelurahan" value="{{ old('kode_kelurahan', $kelurahan->kode_kelurahan) }}" required>
            @error('kode_kelurahan') <div class="err">{{ $message }}</div> @enderror

            <label>Nama Kelurahan</label>
            <input type="text" name="nama_kelurahan" value="{{ old('nama_kelurahan', $kelurahan->nama_kelurahan) }}" required>
            @error('nama_kelurahan') <div class="err">{{ $message }}</div> @enderror

            <button type="submit">Simpan Perubahan</button>
            <a href="{{ route('master.kelurahan.index') }}" class="btn-back">Batal</a>
        </form>
    </div>
</div>
</body>
</html>
