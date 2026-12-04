<?php

namespace App\Services;

use App\Models\Poll;
use App\Support\Tz;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PollService
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Poll::query()
            ->with('category:id,title')
            // количество ответов (без исключённых) — подзапросом, без N+1
            ->withCount(['responses' => fn ($q) => $q->where('is_excluded', false)])
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('title', 'like', '%' . addcslashes($v, '%_\\') . '%'));

        match ($filters['sort'] ?? 'created_desc') {
            'created_asc'    => $query->orderBy('created_at')->orderBy('id'),
            'responses_desc' => $query->orderByDesc('responses_count')->orderByDesc('id'),
            'responses_asc'  => $query->orderBy('responses_count')->orderBy('id'),
            default          => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $query->paginate(10)->withQueryString(); // фильтры сохраняются при переходе по страницам
    }

    /** Опрос со всеми вопросами и вариантами сохраняется в одной транзакции. */
    public function create(array $data): Poll
    {
        return DB::transaction(function () use ($data) {
            $poll = new Poll([
                'category_id' => $data['category_id'],
                'title'       => $data['title'],
                'description' => $data['description'],
                'starts_at'   => Tz::toUtc($data['starts_at'] ?? null),
                'ends_at'     => Tz::toUtc($data['ends_at'] ?? null),
            ]);
            $poll->status = Poll::STATUS_DRAFT; // новый опрос — всегда черновик, статус из формы не принимается
            $poll->save();

            $this->storeQuestions($poll, $data['questions']);

            return $poll;
        });
    }

    private function storeQuestions(Poll $poll, array $questions): void
    {
        foreach (array_values($questions) as $position => $input) {
            $type = $input['type'];

            $question = $poll->questions()->create([
                'type'        => $type,
                'text'        => trim($input['text']),
                'is_required' => (bool) ($input['is_required'] ?? true),
                'position'    => $position + 1,
                // параметры, не относящиеся к типу, отбрасываем
                'scale_max'   => $type === 'scale' ? (int) $input['scale_max'] : null,
                'min_choices' => $type === 'multiple' ? (int) $input['min_choices'] : null,
                'max_choices' => $type === 'multiple' ? (int) $input['max_choices'] : null,
            ]);

            if (in_array($type, ['single', 'multiple'], true)) {
                foreach (array_values($input['options']) as $optionPosition => $text) {
                    $question->options()->create([
                        'text'     => trim($text),
                        'position' => $optionPosition + 1,
                    ]);
                }
            }
        }
    }
}