@extends('layouts.admin')

@section('title', 'Новый опрос')

@section('content')
    @php
        // После ошибки валидации форма строится из введённых данных (включая динамические вопросы)
        $questions = old('questions', [[]]);
        $nextQuestion = $questions ? max(array_keys($questions)) + 1 : 0;
    @endphp

    <div class="card">
        <h2>Новый опрос</h2>

        <form method="POST" action="{{ route('admin.polls.store') }}">
            @csrf

            <label for="title">Заголовок</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}">
            @error('title') <div class="error">{{ $message }}</div> @enderror

            <label for="description">Описание</label>
            <textarea id="description" name="description">{{ old('description') }}</textarea>
            @error('description') <div class="error">{{ $message }}</div> @enderror

            <label for="category_id">Категория</label>
            <select id="category_id" name="category_id">
                <option value="">— выберите —</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->title }}</option>
                @endforeach
            </select>
            @error('category_id') <div class="error">{{ $message }}</div> @enderror

            <div class="inline">
                <div>
                    <label for="starts_at">Начало ({{ App\Support\Tz::name() }})</label>
                    <input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at') }}">
                    @error('starts_at') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="ends_at">Окончание ({{ App\Support\Tz::name() }})</label>
                    <input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at') }}">
                    @error('ends_at') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <h3>Вопросы</h3>
            @error('questions') <div class="error">{{ $message }}</div> @enderror

            <div id="questions" data-next="{{ $nextQuestion }}">
                @foreach ($questions as $i => $q)
                    @include('admin.polls._question', ['i' => $i, 'q' => $q])
                @endforeach
            </div>

            <p><button type="button" class="btn-secondary" id="add-question">+ Добавить вопрос</button></p>

            <p class="actions">
                <button type="submit">Создать опрос</button>
                <a class="btn btn-secondary" href="{{ route('admin.polls.index') }}">Отмена</a>
            </p>
        </form>
    </div>

    {{-- Шаблоны для динамического добавления; __Q__ и __O__ заменяются в JS --}}
    <template id="tpl-question">
        @include('admin.polls._question', ['i' => '__Q__', 'q' => []])
    </template>
    <template id="tpl-option">
        @include('admin.polls._option', ['i' => '__Q__', 'o' => '__O__', 'text' => ''])
    </template>

    <script src="{{ asset('js/poll-form.js') }}"></script>
@endsection