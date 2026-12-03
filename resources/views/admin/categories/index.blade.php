@extends('layouts.admin')

@section('title', 'Категории')

@section('content')
    <div class="card">
        <h2>Категории</h2>

        @can('create', App\Models\Category::class)
            <p><a class="btn" href="{{ route('admin.categories.create') }}">Добавить категорию</a></p>
        @endcan

        <table>
            <thead>
            <tr><th>Заголовок</th><th>Опросов</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($categories as $category)
                <tr>
                    <td>{{ $category->title }}</td>
                    <td>{{ $category->polls_count }}</td>
                    <td>
                        @can('update', $category)
                            <div class="actions">
                                <a class="btn btn-secondary" href="{{ route('admin.categories.edit', $category) }}">Изменить</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                      onsubmit="return confirm('Удалить категорию?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn-danger" type="submit">Удалить</button>
                                </form>
                            </div>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="3">Категорий пока нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection