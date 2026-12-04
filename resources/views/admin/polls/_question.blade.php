@php
    $q = is_array($q) ? $q : [];
    $type = $q['type'] ?? 'single';
    $options = is_array($q['options'] ?? null) ? $q['options'] : ['', ''];
    $required = array_key_exists('is_required', $q) ? (bool) $q['is_required'] : true;
    $nextOption = $options ? max(array_keys($options)) + 1 : 0;
@endphp
<div class="question" data-index="{{ $i }}" data-next-option="{{ $nextOption }}">
    <div class="question-head">
        <strong>Вопрос <span class="q-number"></span></strong>
        <button type="button" class="btn-danger js-remove-question">Удалить вопрос</button>
    </div>

    <label>Тип вопроса</label>
    <select name="questions[{{ $i }}][type]" class="js-type">
        <option value="single" @selected($type === 'single')>Один вариант</option>
        <option value="multiple" @selected($type === 'multiple')>Несколько вариантов</option>
        <option value="scale" @selected($type === 'scale')>Шкала</option>
        <option value="text" @selected($type === 'text')>Свободный ответ</option>
    </select>
    @if ($errors->has("questions.$i.type")) <div class="error">{{ $errors->first("questions.$i.type") }}</div> @endif

    <label>Текст вопроса</label>
    <input type="text" name="questions[{{ $i }}][text]" value="{{ $q['text'] ?? '' }}">
    @if ($errors->has("questions.$i.text")) <div class="error">{{ $errors->first("questions.$i.text") }}</div> @endif

    <p>
        <input type="hidden" name="questions[{{ $i }}][is_required]" value="0">
        <label style="display:inline">
            <input type="checkbox" name="questions[{{ $i }}][is_required]" value="1" @checked($required)>
            Обязательный вопрос
        </label>
    </p>

    <div class="q-scale">
        <label>Шкала от 1 до</label>
        <select name="questions[{{ $i }}][scale_max]">
            <option value="5" @selected(($q['scale_max'] ?? 5) == 5)>5</option>
            <option value="10" @selected(($q['scale_max'] ?? 5) == 10)>10</option>
        </select>
        @if ($errors->has("questions.$i.scale_max")) <div class="error">{{ $errors->first("questions.$i.scale_max") }}</div> @endif
    </div>

    <div class="q-options">
        <label>Варианты ответа (от 2 до 6)</label>
        @if ($errors->has("questions.$i.options")) <div class="error">{{ $errors->first("questions.$i.options") }}</div> @endif
        <div class="options-list">
            @foreach ($options as $o => $text)
                @include('admin.polls._option', ['i' => $i, 'o' => $o, 'text' => $text])
            @endforeach
        </div>
        <button type="button" class="btn-secondary js-add-option">+ Вариант</button>

        <div class="q-multiple inline">
            <div>
                <label>Минимум выбранных</label>
                <input type="number" min="1" name="questions[{{ $i }}][min_choices]" value="{{ $q['min_choices'] ?? 1 }}">
                @if ($errors->has("questions.$i.min_choices")) <div class="error">{{ $errors->first("questions.$i.min_choices") }}</div> @endif
            </div>
            <div>
                <label>Максимум выбранных</label>
                <input type="number" min="1" name="questions[{{ $i }}][max_choices]" value="{{ $q['max_choices'] ?? 2 }}">
                @if ($errors->has("questions.$i.max_choices")) <div class="error">{{ $errors->first("questions.$i.max_choices") }}</div> @endif
            </div>
        </div>
    </div>
</div>