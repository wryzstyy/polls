<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Админ-панель') — Опросы</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="topbar">
    <nav>
        <a href="{{ route('admin.dashboard') }}">Главная</a>
        <a href="{{ route('admin.categories.index') }}">Категории</a>
        <a href="{{ route('admin.polls.index') }}">Опросы</a>
    </nav>
    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <span>{{ auth()->user()->login }} ({{ auth()->user()->role }})</span>
        <button class="btn-link" type="submit">Выйти</button>
    </form>
</div>
<div class="container">
    @if (session('error'))
        <div class="alert-error">{{ session('error') }}</div>
    @endif
    @yield('content')
</div>
</body>
</html>