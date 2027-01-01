<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar WP — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:640px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        h1{font-size:18px;margin-top:0}
        label{display:block;font-size:13px;margin-bottom:4px;color:#444;margin-top:12px}
        input,select,textarea{width:100%;padding:9px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;font-size:14px;font-family:inherit}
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
        <h1>Daftarkan Wajib Pajak</h1>
        @if ($errors->any())<div class="alert-error">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('wajib-pajak.store') }}">
            @csrf

            <label>Jenis WP</label>
            <select name="jenis_wp" required>
                <option value="">-- Pilih Jenis --</option>
                <option value="ORANG_PRIBADI" {{ old('jenis_wp') === 'ORANG_PRIBADI' ? 'selected' : '' }}>Orang Pribadi</option>
                <option value="BADAN" {{ old('jenis_wp') === 'BADAN' ? 'selected' : '' }}>Badan (PT/CV/Yayasan/dll)</option>
            </select>

            <label>Nama WP</label>
            <input type="text" name="nama_wp" value="{{ old('nama_wp') }}" required>

            <label>Nama Penanggung Jawab <span style="font-size:11px;color:#999">(wajib untuk Badan)</span></label>
            <input type="text" name="nama_penanggung_jawab" value="{{ old('nama_penanggung_jawab') }}">

            <label>NIK <span style="font-size:11px;color:#999">(16 digit, wajib untuk Orang Pribadi)</span></label>
            <input type="text" name="nik" value="{{ old('nik') }}" maxlength="16" inputmode="numeric" pattern="[0-9]{16}" placeholder="mis: 3201010101010001">
            <div class="hint">Disimpan ter-enkripsi + di-hash untuk uniqueness. Pencarian NIK harus 16 digit persis.</div>

            <div class="row">
                <div>
                    <label>NIB <span style="font-size:11px;color:#999">(Badan)</span></label>
                    <input type="text" name="nib" value="{{ old('nib') }}">
                </div>
                <div>
                    <label>NPWP <span style="font-size:11px;color:#999">(Badan)</span></label>
                    <input type="text" name="npwp" value="{{ old('npwp') }}">
                </div>
            </div>
            <div class="hint">Untuk Badan: minimal salah satu dari NIB atau NPWP wajib diisi.</div>

            <label>Alamat</label>
            <textarea name="alamat" required>{{ old('alamat') }}</textarea>

            <div class="row">
                <div>
                    <label>Kecamatan / Kelurahan</label>
                    <select name="kelurahan_id" required>
                        <option value="">-- Pilih Kelurahan --</option>
                        @foreach ($kecamatans as $kec)
                            <optgroup label="{{ $kec->nama_kecamatan }}">
                                @foreach ($kec->kelurahans as $kel)
                                    <option value="{{ $kel->id }}" {{ old('kelurahan_id') == $kel->id ? 'selected' : '' }}>
                                        {{ $kel->nama_kelurahan }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Kode Pos</label>
                    <input type="text" name="kode_pos" value="{{ old('kode_pos') }}" maxlength="10">
                </div>
            </div>

            <label>No. HP / WhatsApp</label>
            <input type="text" name="no_hp" value="{{ old('no_hp') }}" required>

            <label>Email</label>
            <input type="email" name="email" value="{{ old('email') }}">

            <button type="submit">Simpan (DRAFT)</button>
            <a href="{{ route('wajib-pajak.index') }}" class="btn-back">Batal</a>
        </form>
    </div>
</div>
</body>
</html>
