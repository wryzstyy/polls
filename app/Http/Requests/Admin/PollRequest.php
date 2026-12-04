<?php

namespace App\Http\Requests\Admin;

use App\Models\Poll;
use App\Models\PollQuestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PollRequest extends FormRequest
{
    public function authorize(): bool
    {
        $poll = $this->route('poll');

        return $poll instanceof Poll
            ? $this->user()->can('update', $poll)
            : $this->user()->can('create', Poll::class);
    }

    public function rules(): array
    {
        $rules = [
            'title'       => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'starts_at'   => ['nullable', 'date'],
            'ends_at'     => ['nullable', 'date', 'after:starts_at'],
            'questions'   => ['required', 'array', 'min:1'],
        ];

        foreach ((array) $this->input('questions', []) as $i => $question) {
            $type = is_array($question) ? ($question['type'] ?? null) : null;

            $rules["questions.$i.id"] = ['nullable', 'integer'];
            $rules["questions.$i.type"] = ['required', Rule::in(PollQuestion::TYPES)];
            $rules["questions.$i.text"] = ['required', 'string', 'min:3', 'max:255'];
            $rules["questions.$i.is_required"] = ['nullable', 'boolean'];

            if (in_array($type, ['single', 'multiple'], true)) {
                $rules["questions.$i.options"] = ['required', 'array', 'min:2', 'max:6'];
                $rules["questions.$i.options.*"] = ['required', 'string', 'max:128', 'distinct:ignore_case'];
                $rules["questions.$i.option_ids"] = ['nullable', 'array'];
                $rules["questions.$i.option_ids.*"] = ['nullable', 'integer'];
            }

            if ($type === 'multiple') {
                $rules["questions.$i.min_choices"] = ['required', 'integer', 'min:1'];
                $rules["questions.$i.max_choices"] = ['required', 'integer', 'min:1'];
            }

            if ($type === 'scale') {
                $rules["questions.$i.scale_max"] = ['required', 'integer', 'in:5,10'];
            }
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $this->checkChoiceLimits($validator);

                $poll = $this->route('poll');
                if ($poll instanceof Poll) {
                    $this->checkAgainstStoredPoll($validator, $poll);
                }
            },
        ];
    }

    /** 1 ≤ min ≤ max ≤ количество вариантов. */
    private function checkChoiceLimits(Validator $validator): void
    {
        foreach ((array) $this->input('questions', []) as $i => $question) {
            if (! is_array($question) || ($question['type'] ?? null) !== 'multiple') {
                continue;
            }

            $count = is_array($question['options'] ?? null) ? count($question['options']) : 0;
            $min = (int) ($question['min_choices'] ?? 0);
            $max = (int) ($question['max_choices'] ?? 0);

            if ($min >= 1 && $max >= 1 && $max < $min) {
                $validator->errors()->add("questions.$i.max_choices", 'Максимум не может быть меньше минимума.');
            } elseif ($max > $count && $count >= 2) {
                $validator->errors()->add("questions.$i.max_choices", 'Максимум не может превышать количество вариантов.');
            }
        }
    }

    /** Сверка присланной формы с сохранённым опросом по правилам редактирования. */
    private function checkAgainstStoredPoll(Validator $validator, Poll $poll): void
    {
        $mode = $poll->editMode();
        $errors = $validator->errors();
        $existing = $poll->questions()->with('options')->get()->keyBy('id');
        $questions = is_array($this->input('questions')) ? $this->input('questions') : [];

        // 1. Во всех режимах: id вопросов и вариантов должны принадлежать этому опросу
        $seen = [];
        foreach ($questions as $i => $q) {
            if (! is_array($q)) {
                continue;
            }

            $id = (int) ($q['id'] ?? 0);
            $model = $id ? $existing->get($id) : null;

            if ($id && (! $model || in_array($id, $seen, true))) {
                $errors->add("questions.$i.id", 'Вопрос не принадлежит этому опросу.');
                continue;
            }
            if ($id) {
                $seen[] = $id;
            }

            $optionIds = array_filter(array_map('intval', (array) ($q['option_ids'] ?? [])));
            if ($optionIds) {
                $own = $model ? $model->options->pluck('id')->all() : [];
                if (array_diff($optionIds, $own) || count($optionIds) !== count(array_unique($optionIds))) {
                    $errors->add("questions.$i.options", 'Недопустимые варианты ответа.');
                }
            }
        }

        if ($mode === Poll::MODE_FULL) {
            return;
        }

        // 2. Опубликован или закрыт: нельзя добавлять и удалять вопросы
        $submittedIds = collect($questions)
            ->map(fn ($q) => is_array($q) ? (int) ($q['id'] ?? 0) : 0)
            ->values();

        if ($submittedIds->contains(0) || $submittedIds->count() !== $existing->count()) {
            $errors->add('questions', 'В опубликованном опросе нельзя добавлять и удалять вопросы.');

            return;
        }

        // 3. Тип, параметры, обязательность и состав вариантов менять нельзя
        foreach ($questions as $i => $q) {
            $model = $existing->get((int) $q['id']);
            if (! $model) {
                continue;
            }

            $required = filter_var($q['is_required'] ?? true, FILTER_VALIDATE_BOOLEAN);

            $changed = ($q['type'] ?? null) !== $model->type
                || $required !== (bool) $model->is_required
                || ($model->type === 'scale' && (int) ($q['scale_max'] ?? 0) !== (int) $model->scale_max)
                || ($model->type === 'multiple' && (
                    (int) ($q['min_choices'] ?? 0) !== (int) $model->min_choices
                    || (int) ($q['max_choices'] ?? 0) !== (int) $model->max_choices
                ));

            if ($changed) {
                $errors->add("questions.$i.type", 'Тип и параметры вопроса менять нельзя.');
                continue;
            }

            if (in_array($model->type, ['single', 'multiple'], true)) {
                $submitted = array_map('intval', array_values((array) ($q['option_ids'] ?? [])));

                if ($submitted !== $model->options->pluck('id')->all()) {
                    $errors->add("questions.$i.options", 'В опубликованном опросе нельзя добавлять, удалять и переставлять варианты.');
                }
            }
        }

        // 4. Есть ответы: нельзя менять порядок вопросов и категорию
        if ($mode === Poll::MODE_TEXTS_ONLY) {
            if ($submittedIds->all() !== $existing->keys()->all()) {
                $errors->add('questions', 'Нельзя менять порядок вопросов в опросе с ответами.');
            }

            if ((int) $this->input('category_id') !== (int) $poll->category_id) {
                $errors->add('category_id', 'Нельзя менять категорию опроса, на который уже есть ответы.');
            }
        }
    }

    public function messages(): array
    {
        return [
            'title.required'       => 'Введите заголовок.',
            'title.min'            => 'Заголовок должен быть не короче 3 символов.',
            'title.max'            => 'Заголовок должен быть не длиннее 255 символов.',
            'description.required' => 'Введите описание.',
            'description.max'      => 'Описание должно быть не длиннее 2000 символов.',
            'category_id.required' => 'Выберите категорию.',
            'category_id.exists'   => 'Выбранной категории не существует.',
            'starts_at.date'       => 'Укажите корректные дату и время начала.',
            'ends_at.date'         => 'Укажите корректные дату и время окончания.',
            'ends_at.after'        => 'Окончание должно быть строго позже начала.',
            'questions.required'   => 'Добавьте хотя бы один вопрос.',
            'questions.min'        => 'Добавьте хотя бы один вопрос.',

            'questions.*.type.required' => 'Выберите тип вопроса.',
            'questions.*.type.in'       => 'Недопустимый тип вопроса.',
            'questions.*.text.required' => 'Введите текст вопроса.',
            'questions.*.text.min'      => 'Вопрос должен быть не короче 3 символов.',
            'questions.*.text.max'      => 'Вопрос должен быть не длиннее 255 символов.',

            'questions.*.options.required'   => 'Добавьте варианты ответа.',
            'questions.*.options.min'        => 'Нужно минимум 2 варианта ответа.',
            'questions.*.options.max'        => 'Допускается не более 6 вариантов ответа.',
            'questions.*.options.*.required' => 'Введите текст варианта.',
            'questions.*.options.*.max'      => 'Вариант должен быть не длиннее 128 символов.',
            'questions.*.options.*.distinct' => 'Варианты внутри вопроса не должны повторяться.',

            'questions.*.min_choices.required' => 'Укажите минимальное количество выбранных вариантов.',
            'questions.*.min_choices.min'      => 'Минимум должен быть не меньше 1.',
            'questions.*.max_choices.required' => 'Укажите максимальное количество выбранных вариантов.',
            'questions.*.max_choices.min'      => 'Максимум должен быть не меньше 1.',
            'questions.*.scale_max.required'   => 'Выберите границу шкалы.',
            'questions.*.scale_max.in'         => 'Шкала может быть только до 5 или до 10.',
        ];
    }
}