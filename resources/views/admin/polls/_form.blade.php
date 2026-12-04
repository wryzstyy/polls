@php
    $isEdit = $poll->exists;
    $mode = $mode ?? 'full';
    $locked = $mode !== 'full';
    $questions = old('questions', $questions ?? [[]]);
    $nextQuestion = $questions ? max(array_keys($questions)) + 1 : 0;
@endphp

@if ($mode === 'structure_locked')
    <div class="alert-info">Опрос опубликован или закрыт: нельзя добавлять и удалять вопросы и варианты, менять тип и параметры вопросов. Можно менять тексты, порядок вопросов, категорию и период.</div>
@elseif ($mode === 'texts_only')
    <div class="alert-info">На опрос уже есть ответы: можно менять только заголовок, описание, период и тексты вопросов и вариантов.</div>
@endif

<form method="POST" action="{{ $action }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <label for="title">Заголовок</label>
    <input type="text" id="title" name="title" value="{{ old('title', $poll->title) }}">
    @error('title') <div class="error">{{ $message }}</div> @enderror

    <label for="description">Описание</label>
    <textarea id="description" name="description">{{ old('description', $poll->description) }}</textarea>
    @error('description') <div class="error">{{ $message }}</div> @enderror

    <label for="category_id">Категория</label>
    @if ($mode === 'texts_only')
        <input type="hidden" name="category_id" value="{{ $poll->category_id }}">
    @endif
    <select id="category_id" name="{{ $mode === 'texts_only' ? '' : 'category_id' }}" @disabled($mode === 'texts_only')>
        <option value="">— выберите —</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(old('category_id', $poll->category_id) == $category->id)>{{ $category->title }}</option>
        @endforeach
    </select>
    @error('category_id') <div class="error">{{ $message }}</div> @enderror

    <div class="inline">
        <div>
            <label for="starts_at">Начало ({{ App\Support\Tz::name() }})</label>
            <input type="datetime-local" id="starts_at" name="starts_at"
                   value="{{ old('starts_at', App\Support\Tz::inputValue($poll->starts_at)) }}">
            @error('starts_at') <div class="error">{{ $message }}</div> @enderror
        </div>
        <div>
            <label for="ends_at">Окончание ({{ App\Support\Tz::name() }})</label>
            <input type="datetime-local" id="ends_at" name="ends_at"
                   value="{{ old('ends_at', App\Support\Tz::inputValue($poll->ends_at)) }}">
            @error('ends_at') <div class="error">{{ $message }}</div> @enderror
        </div>
    </div>

    <h3>Вопросы</h3>
    @error('questions') <div class="error">{{ $message }}</div> @enderror

    <div id="questions" data-next="{{ $nextQuestion }}">
        @foreach ($questions as $i => $q)
            @include('admin.polls._question', ['i' => $i, 'q' => $q, 'mode' => $mode])
        @endforeach
    </div>

    @unless ($locked)
        <p><button type="button" class="btn-secondary" id="add-question">+ Добавить вопрос</button></p>
    @endunless

    <p class="actions">
        <button type="submit">{{ $isEdit ? 'Сохранить' : 'Создать опрос' }}</button>
        <a class="btn btn-secondary" href="{{ route('admin.polls.index') }}">Отмена</a>
    </p>
</form>

@unless ($locked)
    {{-- Шаблоны для динамического добавления; __Q__ и __O__ заменяются в JS --}}
    <template id="tpl-question">
        @include('admin.polls._question', ['i' => '__Q__', 'q' => [], 'mode' => 'full'])
    </template>
    <template id="tpl-option">
        @include('admin.polls._option', ['i' => '__Q__', 'o' => '__O__', 'text' => '', 'id' => '', 'mode' => 'full'])
    </template>
@endunless

<script src="{{ asset('js/poll-form.js') }}"></script>