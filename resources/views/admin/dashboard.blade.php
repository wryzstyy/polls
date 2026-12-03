@extends('layouts.admin')

@section('title', 'Главная')

@section('content')
    <div class="card">
        <h2>Админ-панель опросов</h2>
        <p>Вы вошли как <strong>{{ auth()->user()->login }}</strong>.</p>
    </div>
@endsection