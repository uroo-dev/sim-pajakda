<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Login — SIM PAJAKDA</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: sans-serif;
            background: #f4f6f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0
        }

        .card {
            background: #fff;
            padding: 32px;
            border-radius: 8px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .08);
            width: 340px
        }

        h1 {
            font-size: 18px;
            margin: 0 0 20px
        }

        label {
            display: block;
            font-size: 13px;
            margin-bottom: 4px;
            color: #444
        }

        input {
            width: 100%;
            padding: 9px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
            margin-bottom: 14px
        }

        button {
            width: 100%;
            padding: 10px;
            background: #1e88e5;
            color: #fff;
            border: 0;
            border-radius: 4px;
            cursor: pointer
        }

        .err {
            color: #d32f2f;
            font-size: 12px;
            margin: -8px 0 12px
        }
    </style>
</head>

<body>
    <div class="card">
        <h1>Login SIM PAJAKDA</h1>
        @if ($errors->any())
            <div class="err">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ url('/login') }}">
            @csrf
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus>
            <label>Password</label>
            <input type="password" name="password" required>
            <button type="submit">Masuk</button>
        </form>
    </div>
</body>

</html>
