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
        return $this->user()->can('create', Poll::class);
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

            $rules["questions.$i.type"] = ['required', Rule::in(PollQuestion::TYPES)];
            $rules["questions.$i.text"] = ['required', 'string', 'min:3', 'max:255'];
            $rules["questions.$i.is_required"] = ['nullable', 'boolean'];

            if (in_array($type, ['single', 'multiple'], true)) {
                $rules["questions.$i.options"] = ['required', 'array', 'min:2', 'max:6'];
                $rules["questions.$i.options.*"] = ['required', 'string', 'max:128', 'distinct:ignore_case'];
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

    /** Взаимосвязи min / max / количество вариантов: 1 ≤ min ≤ max ≤ n. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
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
            },
        ];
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

            'questions.*.options.required' => 'Добавьте варианты ответа.',
            'questions.*.options.min'      => 'Нужно минимум 2 варианта ответа.',
            'questions.*.options.max'      => 'Допускается не более 6 вариантов ответа.',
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