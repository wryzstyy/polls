<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — Опросы</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="card login-card">
    <h2>Вход в админ-панель</h2>
    <form method="POST" action="{{ route('admin.login.submit') }}">
        @csrf
        <label for="login">Логин</label>
        <input type="text" id="login" name="login" value="{{ old('login') }}" autofocus>
        @error('login') <div class="error">{{ $message }}</div> @enderror

        <label for="password">Пароль</label>
        <input type="password" id="password" name="password">
        @error('password') <div class="error">{{ $message }}</div> @enderror

        <p><button type="submit">Войти</button></p>
    </form>
</div>
</body>
</html>