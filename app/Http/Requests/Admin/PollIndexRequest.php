<?php

namespace App\Http\Requests\Admin;

use App\Models\Poll;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class PollIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Poll::class);
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'status'      => ['nullable', Rule::in([Poll::STATUS_DRAFT, Poll::STATUS_PUBLISHED, Poll::STATUS_CLOSED])],
            'q'           => ['nullable', 'string', 'max:255'],
            'sort'        => ['nullable', Rule::in(['created_desc', 'created_asc', 'responses_desc', 'responses_asc'])],
            'page'        => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** Испорченные параметры в URL просто сбрасывают фильтры. */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(redirect()->route('admin.polls.index'));
    }
}