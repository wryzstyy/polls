@extends('layouts.admin')

@section('title', 'Опросы')

@section('content')
    <div class="card">
        <h2>Опросы</h2>

        @can('create', App\Models\Poll::class)
            <p><a class="btn" href="{{ route('admin.polls.create') }}">Создать опрос</a>
            <a class="btn btn-secondary" href="{{ route('admin.polls.trashed') }}">Удалённые опросы</a></p>
        @endcan

        <form method="GET" action="{{ route('admin.polls.index') }}" class="filters">
            <div>
                <label for="q">Поиск по заголовку</label>
                <input type="text" id="q" name="q" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div>
                <label for="category_id">Категория</label>
                <select id="category_id" name="category_id">
                    <option value="">Все</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? null) == $category->id)>{{ $category->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status">Статус</label>
                <select id="status" name="status">
                    <option value="">Все</option>
                    <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Черновик</option>
                    <option value="published" @selected(($filters['status'] ?? '') === 'published')>Опубликован</option>
                    <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>Закрыт</option>
                </select>
            </div>
            <div>
                <label for="sort">Сортировка</label>
                <select id="sort" name="sort">
                    <option value="created_desc" @selected(($filters['sort'] ?? 'created_desc') === 'created_desc')>Сначала новые</option>
                    <option value="created_asc" @selected(($filters['sort'] ?? '') === 'created_asc')>Сначала старые</option>
                    <option value="responses_desc" @selected(($filters['sort'] ?? '') === 'responses_desc')>Больше ответов</option>
                    <option value="responses_asc" @selected(($filters['sort'] ?? '') === 'responses_asc')>Меньше ответов</option>
                </select>
            </div>
            <button type="submit">Применить</button>
            <a class="btn btn-secondary" href="{{ route('admin.polls.index') }}">Сбросить</a>
        </form>

        <table>
            <thead>
            <tr>
                <th>Заголовок</th><th>Категория</th><th>Статус</th>
                <th>Период ({{ App\Support\Tz::name() }})</th><th>Ответов</th><th>Создан</th>
                
            </tr>
            </thead>
            <tbody>
            @forelse ($polls as $poll)
                <tr>
                    <td>{{ $poll->title }}</td>
                    <td>{{ $poll->category->title }}</td>
                    <td><span class="badge">{{ $poll->statusLabel() }}</span></td>
                    <td>{{ App\Support\Tz::show($poll->starts_at) }} — {{ App\Support\Tz::show($poll->ends_at) }}</td>
                    <td>{{ $poll->responses_count }}</td>
                    <td>{{ App\Support\Tz::show($poll->created_at) }}</td>
                    <td class="col-actions">
    <p style="margin:0 0 6px"><a class="btn btn-secondary" href="{{ route('admin.polls.links.index', $poll) }}">Ссылки</a></p>
    @can('update', $poll)
        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('admin.polls.edit', $poll) }}">Изменить</a>

            <form method="POST" action="{{ route('admin.polls.copy', $poll) }}">
                @csrf
                <button class="btn-secondary" type="submit">Копировать</button>
            </form>

            <form method="POST" action="{{ route('admin.polls.status', $poll) }}">
                @csrf
                @if ($poll->status === 'published')
                    <input type="hidden" name="status" value="closed">
                    <button type="submit">Закрыть</button>
                @else
                    <input type="hidden" name="status" value="published">
                    <button type="submit">{{ $poll->status === 'closed' ? 'Опубликовать снова' : 'Опубликовать' }}</button>
                @endif
            </form>

            <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}"
                  onsubmit="return confirm('Удалить опрос?')">
                @csrf
                @method('DELETE')
                <button class="btn-danger" type="submit">Удалить</button>
            </form>
        </div>
    @endcan
</td>
                </tr>
            @empty
                <tr><td colspan="7">Опросов не найдено.</td>
            </tr>
            @endforelse
            </tbody>
        </table>

        {{ $polls->links() }}
    </div>
@endsection