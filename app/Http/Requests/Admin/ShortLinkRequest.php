<?php

namespace App\Http\Requests\Admin;

use App\Models\ShortLink;
use App\Support\Tz;
use Illuminate\Foundation\Http\FormRequest;

class ShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ShortLink::class);
    }

    public function rules(): array
    {
        return [
            'name'            => ['required', 'string', 'max:64'],
            'max_completions' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'expires_at'      => [
                'nullable', 'bail', 'date',
                function (string $attribute, mixed $value, \Closure $fail) {
                    // введённое время — в часовом поясе варианта, сравниваем в UTC
                    if (Tz::toUtc($value)->lte(now())) {
                        $fail('Срок действия должен быть в будущем.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'         => 'Введите название ссылки.',
            'name.max'              => 'Название должно быть не длиннее 64 символов.',
            'max_completions.integer' => 'Лимит должен быть целым числом.',
            'max_completions.min'   => 'Лимит должен быть не меньше 1.',
            'max_completions.max'   => 'Слишком большой лимит.',
            'expires_at.date'       => 'Укажите корректные дату и время.',
        ];
    }
}