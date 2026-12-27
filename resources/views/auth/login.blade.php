<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Simpajakda</title>
</head>

<body>
    <main>
        <h1>Masuk ke Simpajakda</h1>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <ul role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>

            <div>
                <label for="password">Kata Sandi</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>

            <button type="submit">Masuk</button>
        </form>
    </main>
</body>

</html>
