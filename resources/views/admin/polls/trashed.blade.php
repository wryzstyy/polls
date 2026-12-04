@extends('layouts.admin')

@section('title', 'Удалённые опросы')

@section('content')
    <div class="card">
        <h2>Удалённые опросы</h2>
        <p><a class="btn btn-secondary" href="{{ route('admin.polls.index') }}">← К списку опросов</a></p>
        <p>Восстановить опрос нельзя. Ответы и статистика остаются доступными только для просмотра.</p>

        <table>
            <thead>
            <tr><th>Заголовок</th><th>Категория</th><th>Ответов</th><th>Удалён ({{ App\Support\Tz::name() }})</th></tr>
            </thead>
            <tbody>
            @forelse ($polls as $poll)
                <tr>
                    <td>{{ $poll->title }}</td>
                    <td>{{ $poll->category->title }}</td>
                    <td>{{ $poll->responses_count }}</td>
                    <td>{{ App\Support\Tz::show($poll->deleted_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Удалённых опросов нет.</td></tr>
            @endforelse
            </tbody>
        </table>

        {{ $polls->links() }}
    </div>
@endsection