<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category
            ? $this->user()->can('update', $category)
            : $this->user()->can('create', Category::class);
    }

    public function rules(): array
    {
        return [
            'title' => [
                'required', 'string', 'min:3', 'max:255',
                // Без учёта регистра (коллация utf8mb4_unicode_ci); пробелы по краям
                // убирает глобальный middleware TrimStrings
                Rule::unique('categories', 'title')->ignore($this->route('category')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Введите заголовок.',
            'title.min'      => 'Заголовок должен быть не короче 3 символов.',
            'title.max'      => 'Заголовок должен быть не длиннее 255 символов.',
            'title.unique'   => 'Категория с таким заголовком уже существует.',
        ];
    }
}