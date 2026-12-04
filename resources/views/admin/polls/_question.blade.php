@php
    $mode = $mode ?? 'full';
    $locked = $mode !== 'full';              // структуру менять нельзя
    $canReorder = $mode !== 'texts_only';    // порядок вопросов менять можно
    $q = is_array($q) ? $q : [];
    $type = $q['type'] ?? 'single';
    $options = is_array($q['options'] ?? null) ? $q['options'] : ['', ''];
    $optionIds = is_array($q['option_ids'] ?? null) ? $q['option_ids'] : [];
    $required = array_key_exists('is_required', $q) ? filter_var($q['is_required'], FILTER_VALIDATE_BOOLEAN) : true;
    $nextOption = $options ? max(array_keys($options)) + 1 : 0;
    $typeLabels = ['single' => 'Один вариант', 'multiple' => 'Несколько вариантов', 'scale' => 'Шкала', 'text' => 'Свободный ответ'];
@endphp
<div class="question" data-index="{{ $i }}" data-next-option="{{ $nextOption }}">
    <div class="question-head">
        <strong>Вопрос <span class="q-number"></span></strong>
        <span class="actions">
            @if ($canReorder)
                <button type="button" class="btn-secondary js-move-up">↑</button>
                <button type="button" class="btn-secondary js-move-down">↓</button>
            @endif
            @unless ($locked)
                <button type="button" class="btn-danger js-remove-question">Удалить вопрос</button>
            @endunless
        </span>
    </div>

    <input type="hidden" name="questions[{{ $i }}][id]" value="{{ $q['id'] ?? '' }}">
    @if ($errors->has("questions.$i.id")) <div class="error">{{ $errors->first("questions.$i.id") }}</div> @endif

    <label>Тип вопроса</label>
    @if ($locked)
        <div>{{ $typeLabels[$type] ?? $type }}</div>
        <input type="hidden" class="js-type" name="questions[{{ $i }}][type]" value="{{ $type }}">
    @else
        <select name="questions[{{ $i }}][type]" class="js-type">
            @foreach ($typeLabels as $value => $label)
                <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
            @endforeach
        </select>
    @endif
    @if ($errors->has("questions.$i.type")) <div class="error">{{ $errors->first("questions.$i.type") }}</div> @endif

    <label>Текст вопроса</label>
    <input type="text" name="questions[{{ $i }}][text]" value="{{ $q['text'] ?? '' }}">
    @if ($errors->has("questions.$i.text")) <div class="error">{{ $errors->first("questions.$i.text") }}</div> @endif

    @if ($locked)
        <p>{{ $required ? 'Обязательный вопрос' : 'Необязательный вопрос' }}</p>
        <input type="hidden" name="questions[{{ $i }}][is_required]" value="{{ $required ? 1 : 0 }}">
    @else
        <p>
            <input type="hidden" name="questions[{{ $i }}][is_required]" value="0">
            <label style="display:inline">
                <input type="checkbox" name="questions[{{ $i }}][is_required]" value="1" @checked($required)>
                Обязательный вопрос
            </label>
        </p>
    @endif

    <div class="q-scale">
        @if ($locked)
            <p>Шкала от 1 до {{ $q['scale_max'] ?? 5 }}</p>
            <input type="hidden" name="questions[{{ $i }}][scale_max]" value="{{ $q['scale_max'] ?? 5 }}">
        @else
            <label>Шкала от 1 до</label>
            <select name="questions[{{ $i }}][scale_max]">
                <option value="5" @selected(($q['scale_max'] ?? 5) == 5)>5</option>
                <option value="10" @selected(($q['scale_max'] ?? 5) == 10)>10</option>
            </select>
        @endif
        @if ($errors->has("questions.$i.scale_max")) <div class="error">{{ $errors->first("questions.$i.scale_max") }}</div> @endif
    </div>

    <div class="q-options">
        <label>Варианты ответа{{ $locked ? '' : ' (от 2 до 6)' }}</label>
        @if ($errors->has("questions.$i.options")) <div class="error">{{ $errors->first("questions.$i.options") }}</div> @endif
        <div class="options-list">
            @foreach ($options as $o => $text)
                @include('admin.polls._option', ['i' => $i, 'o' => $o, 'text' => $text, 'id' => $optionIds[$o] ?? '', 'mode' => $mode])
            @endforeach
        </div>
        @unless ($locked)
            <button type="button" class="btn-secondary js-add-option">+ Вариант</button>
        @endunless

        <div class="q-multiple inline">
            @if ($locked)
                <p>Выбрать от {{ $q['min_choices'] ?? 1 }} до {{ $q['max_choices'] ?? 2 }}</p>
                <input type="hidden" name="questions[{{ $i }}][min_choices]" value="{{ $q['min_choices'] ?? 1 }}">
                <input type="hidden" name="questions[{{ $i }}][max_choices]" value="{{ $q['max_choices'] ?? 2 }}">
            @else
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
            @endif
        </div>
    </div>
</div>