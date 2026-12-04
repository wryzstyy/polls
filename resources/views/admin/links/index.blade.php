@extends('layouts.admin')

@section('title', 'Короткие ссылки')

@section('content')
    <div class="card">
        <h2>Короткие ссылки</h2>
        <p>Опрос: <strong>{{ $poll->title }}</strong> <span class="badge">{{ $poll->statusLabel() }}</span></p>
        <p><a class="btn btn-secondary" href="{{ route('admin.polls.index') }}">← К списку опросов</a></p>

        @if ($poll->status === 'draft')
            <div class="alert-info">Опрос пока черновик: по ссылкам он откроется только после публикации.</div>
        @endif

        @can('create', App\Models\ShortLink::class)
            <h3>Новая ссылка</h3>
            <form method="POST" action="{{ route('admin.polls.links.store', $poll) }}">
                @csrf
                <div class="inline">
                    <div>
                        <label for="name">Название</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Рассылка в Telegram">
                        @error('name') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="max_completions">Лимит прохождений</label>
                        <input type="number" id="max_completions" name="max_completions" min="1" value="{{ old('max_completions') }}" placeholder="без лимита">
                        @error('max_completions') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="expires_at">Действует до ({{ App\Support\Tz::name() }})</label>
                        <input type="datetime-local" id="expires_at" name="expires_at" value="{{ old('expires_at') }}">
                        @error('expires_at') <div class="error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <p><button type="submit">Создать ссылку</button></p>
            </form>
        @endcan

        <h3>Ссылки опроса</h3>
        <table>
            <thead>
            <tr>
                <th>Ссылка</th><th>Название</th><th>Переходов</th><th>Завершено</th>
                <th>Конверсия</th><th>Остаток лимита</th><th>Действует до</th><th>Статус</th><th></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($links as $link)
                <tr>
                    <td class="url">{{ $link->fullUrl() }}</td>
                    <td>{{ $link->name }}</td>
                    <td>{{ $link->visits_count }}</td>
                    <td>{{ $link->completions() }}</td>
                    <td>{{ $link->conversion() ?? '—' }}</td>
                    <td>{{ $link->remaining() ?? 'без лимита' }}</td>
                    <td>{{ $link->expires_at ? App\Support\Tz::show($link->expires_at) : '—' }}</td>
                    <td><span class="badge">{{ $link->statusLabel() }}</span></td>
                    <td class="col-actions">
                        @can('update', $link)
                            <div class="actions">
                                <form method="POST" action="{{ route('admin.links.toggle', $link) }}">
                                    @csrf
                                    <button class="btn-secondary" type="submit">{{ $link->is_active ? 'Отключить' : 'Включить' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.links.destroy', $link) }}"
                                      onsubmit="return confirm('Удалить ссылку без возможности восстановления?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn-danger" type="submit">Удалить</button>
                                </form>
                            </div>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="9">Ссылок пока нет.</td></tr>
            @endforelse
            </tbody>
        </table>

        {{ $links->links() }}
    </div>
@endsection