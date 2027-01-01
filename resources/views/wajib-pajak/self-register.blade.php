<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Wajib Pajak — SIM PAJAKDA</title>
    <style>
        body{font-family:sans-serif;background:#f4f6f8;margin:0;padding:32px}
        .container{max-width:640px;margin:auto}
        .card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        h1{font-size:18px;margin-top:0}
        .info{background:#e3f2fd;color:#1565c0;padding:12px;border-radius:4px;font-size:13px;margin-bottom:16px}
        label{display:block;font-size:13px;margin-bottom:4px;color:#444;margin-top:12px}
        input,select,textarea{width:100%;padding:9px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;font-size:14px;font-family:inherit}
        button{padding:10px 16px;background:#1e88e5;color:#fff;border:0;border-radius:4px;cursor:pointer;margin-top:16px;font-size:14px}
        .btn-back{background:#666;padding:10px 16px;color:#fff;border:0;border-radius:4px;text-decoration:none;display:inline-block;margin-top:16px;margin-left:8px;font-size:14px}
        .err{color:#c00;font-size:12px;margin-top:4px}
        .alert-error{background:#fee;color:#c00;padding:10px;border-radius:4px;margin-bottom:16px;font-size:13px}
        .row{display:flex;gap:12px}
        .row>div{flex:1}
    </style>
</head>
<body>
@include('layouts.legacy-navigation')

<div class="container">
    <div class="card">
        <h1>Daftar Wajib Pajak</h1>
        <div class="info">Anda belum terdaftar sebagai Wajib Pajak. Silakan isi formulir di bawah untuk mendaftar. Setelah dikirim, petugas akan memverifikasi data Anda.</div>
        @if ($errors->any())<div class="alert-error">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('portal.register-wp.submit') }}">
            @csrf

            <label>Jenis WP</label>
            <select name="jenis_wp" required>
                <option value="">-- Pilih Jenis --</option>
                <option value="ORANG_PRIBADI" {{ old('jenis_wp') === 'ORANG_PRIBADI' ? 'selected' : '' }}>Orang Pribadi</option>
                <option value="BADAN" {{ old('jenis_wp') === 'BADAN' ? 'selected' : '' }}>Badan</option>
            </select>

            <label>Nama WP / Nama Badan</label>
            <input type="text" name="nama_wp" value="{{ old('nama_wp', auth()->user()->name) }}" required>

            <label>Nama Penanggung Jawab (untuk Badan)</label>
            <input type="text" name="nama_penanggung_jawab" value="{{ old('nama_penanggung_jawab') }}">

            <label>NIK (16 digit, untuk Orang Pribadi)</label>
            <input type="text" name="nik" value="{{ old('nik') }}" maxlength="16" pattern="[0-9]{16}">

            <div class="row">
                <div>
                    <label>NIB (Badan)</label>
                    <input type="text" name="nib" value="{{ old('nib') }}">
                </div>
                <div>
                    <label>NPWP (Badan)</label>
                    <input type="text" name="npwp" value="{{ old('npwp') }}">
                </div>
            </div>

            <label>Alamat</label>
            <textarea name="alamat" required>{{ old('alamat') }}</textarea>

            <div class="row">
                <div>
                    <label>Kelurahan</label>
                    <select name="kelurahan_id" required>
                        <option value="">-- Pilih --</option>
                        @foreach ($kecamatans as $kec)
                            <optgroup label="{{ $kec->nama_kecamatan }}">
                                @foreach ($kec->kelurahans as $kel)
                                    <option value="{{ $kel->id }}" {{ old('kelurahan_id') == $kel->id ? 'selected' : '' }}>{{ $kel->nama_kelurahan }}</option>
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
            <input type="text" name="no_hp" value="{{ old('no_hp', auth()->user()->no_hp) }}" required>

            <label>Email</label>
            <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}">

            <button type="submit">Kirim Pendaftaran</button>
            <a href="{{ route('profile') }}" class="btn-back">Batal</a>
        </form>
    </div>
</div>
</body>
</html>
