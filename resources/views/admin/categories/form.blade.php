@extends('layouts.admin')

@section('title', $category->exists ? 'Изменить категорию' : 'Новая категория')

@section('content')
    <div class="card">
        <h2>{{ $category->exists ? 'Изменить категорию' : 'Новая категория' }}</h2>

        <form method="POST"
              action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <label for="title">Заголовок</label>
            <input type="text" id="title" name="title" value="{{ old('title', $category->title) }}">
            @error('title') <div class="error">{{ $message }}</div> @enderror

            <p class="actions">
                <button type="submit">Сохранить</button>
                <a class="btn btn-secondary" href="{{ route('admin.categories.index') }}">Отмена</a>
            </p>
        </form>
    </div>
@endsection