<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Profil — SIM PAJAKDA</title>
    <style>
        body {
            font-family: sans-serif;
            background: #f4f6f8;
            margin: 0;
            padding: 32px
        }

        .card {
            background: #fff;
            padding: 24px;
            border-radius: 8px;
            max-width: 520px;
            margin: auto;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .08)
        }

        h1 {
            font-size: 18px;
            margin-top: 0
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px
        }

        td {
            padding: 8px 4px;
            border-bottom: 1px solid #eee
        }

        td:first-child {
            color: #666;
            width: 160px
        }

        form {
            display: inline
        }

        button {
            background: #e53935;
            color: #fff;
            border: 0;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 16px
        }
    </style>
</head>

<body>
@include('layouts.legacy-navigation')

    <div class="card">
        <h1>Profil Saya</h1>
        @if($user->hasRole('WAJIB_PAJAK'))
            @if(!$user->wajibPajak)
                <p><a class="btn btn-primary" href="{{ route('portal.register-wp') }}">Daftarkan wajib pajak saya</a></p>
            @else
                <p><a class="btn btn-primary" href="{{ route('portal.dashboard') }}">Buka portal wajib pajak</a></p>
            @endif
        @endif
        <table>
            <tr>
                <td>Nama</td>
                <td>{{ $user->name }}</td>
            </tr>
            <tr>
                <td>Email</td>
                <td>{{ $user->email }}</td>
            </tr>
            <tr>
                <td>No. HP</td>
                <td>{{ $user->no_hp ?? '-' }}</td>
            </tr>
            <tr>
                <td>Role</td>
                <td>{{ $user->role->nama_role ?? '-' }}</td>
            </tr>
            <tr>
                <td>Status</td>
                <td>{{ $user->status }}</td>
            </tr>
            <tr>
                <td>Login terakhir</td>
                <td>{{ $user->last_login_at?->format('d M Y H:i') ?? '-' }}</td>
            </tr>
        </table>
        <form method="POST" action="{{ url('/logout') }}">
            @csrf
            <button type="submit">Logout</button>
        </form>
    </div>
</body>

</html>
