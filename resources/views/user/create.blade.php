<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah User — SIM PAJAKDA</title>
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
        <h1>Tambah User</h1>

        @if ($errors->any())
            <div class="alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('users.store') }}">
            @csrf
            <label>Nama</label>
            <input type="text" name="name" value="{{ old('name') }}" required>
            @error('name') <div class="err">{{ $message }}</div> @enderror

            <label>Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required>
            @error('email') <div class="err">{{ $message }}</div> @enderror

            <label>Password (min 8 karakter)</label>
            <input type="password" name="password" required>
            @error('password') <div class="err">{{ $message }}</div> @enderror

            <label>Nomor HP (opsional)</label>
            <input type="text" name="no_hp" value="{{ old('no_hp') }}">
            @error('no_hp') <div class="err">{{ $message }}</div> @enderror

            <label>Role</label>
            <select name="role_id" required>
                <option value="">-- Pilih Role --</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>
                        {{ $role->nama_role }}
                    </option>
                @endforeach
            </select>
            @error('role_id') <div class="err">{{ $message }}</div> @enderror

            <button type="submit">Simpan</button>
            <a href="{{ route('users.index') }}" class="btn-back">Batal</a>
        </form>
    </div>
</div>
</body>
</html>
