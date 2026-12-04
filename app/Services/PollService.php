<?php

namespace App\Services;

use App\Exceptions\PollStatusException;
use App\Models\Poll;
use App\Models\PollQuestion;
use App\Support\Tz;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PollService
{
    // ---------- Списки ----------

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Poll::query()
            ->with('category:id,title')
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

        return $query->paginate(10)->withQueryString();
    }

    public function paginateTrashed(): LengthAwarePaginator
    {
        return Poll::onlyTrashed()
            ->with('category:id,title')
            ->withCount(['responses' => fn ($q) => $q->where('is_excluded', false)])
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->paginate(10);
    }

    /** Вопросы опроса в том виде, в каком их ждёт форма. */
    public function formQuestions(Poll $poll): array
    {
        return $poll->questions()->with('options')->get()->map(fn ($q) => [
            'id'          => $q->id,
            'type'        => $q->type,
            'text'        => $q->text,
            'is_required' => $q->is_required,
            'scale_max'   => $q->scale_max,
            'min_choices' => $q->min_choices,
            'max_choices' => $q->max_choices,
            'options'     => $q->options->pluck('text')->all(),
            'option_ids'  => $q->options->pluck('id')->all(),
        ])->all();
    }

    // ---------- Создание и редактирование ----------

    public function create(array $data): Poll
    {
        return DB::transaction(function () use ($data) {
            $poll = new Poll($this->pollAttributes($data));
            $poll->status = Poll::STATUS_DRAFT; // новый опрос — всегда черновик
            $poll->save();

            $this->syncQuestions($poll, $data['questions']);

            return $poll;
        });
    }

    public function update(Poll $poll, array $data): Poll
    {
        try {
            return DB::transaction(function () use ($poll, $data) {
                $poll->update($this->pollAttributes($data));
                $this->syncQuestions($poll, $data['questions']);

                return $poll;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'questions' => 'Не удалось сохранить: тексты вариантов конфликтуют (например, два варианта поменяли местами). Измените их по одному.',
            ]);
        }
    }

    private function pollAttributes(array $data): array
    {
        return [
            'category_id' => $data['category_id'],
            'title'       => $data['title'],
            'description' => $data['description'],
            'starts_at'   => Tz::toUtc($data['starts_at'] ?? null),
            'ends_at'     => Tz::toUtc($data['ends_at'] ?? null),
        ];
    }

    /**
     * Приводит вопросы опроса к присланному списку: существующие (по id) обновляются,
     * новые создаются, пропавшие удаляются. Допустимость изменений уже проверена в PollRequest.
     */
    private function syncQuestions(Poll $poll, array $questions): void
    {
        $existing = $poll->questions()->with('options')->get()->keyBy('id');
        $keep = [];

        foreach (array_values($questions) as $position => $input) {
            $type = $input['type'];

            $attributes = [
                'type'        => $type,
                'text'        => trim($input['text']),
                'is_required' => (bool) ($input['is_required'] ?? true),
                'position'    => $position + 1,
                // параметры, не относящиеся к типу, не сохраняем
                'scale_max'   => $type === 'scale' ? (int) $input['scale_max'] : null,
                'min_choices' => $type === 'multiple' ? (int) $input['min_choices'] : null,
                'max_choices' => $type === 'multiple' ? (int) $input['max_choices'] : null,
            ];

            $question = ! empty($input['id']) ? $existing->get((int) $input['id']) : null;

            if ($question) {
                $question->update($attributes);
            } else {
                $question = $poll->questions()->create($attributes);
            }

            $keep[] = $question->id;
            $this->syncOptions($question, $input);
        }

        $existing->except($keep)->each(function (PollQuestion $question) {
            $question->options()->get()->each->delete();
            $question->delete();
        });
    }

    private function syncOptions(PollQuestion $question, array $input): void
    {
        $hasOptions = in_array($input['type'], ['single', 'multiple'], true);
        $options = $hasOptions ? ($input['options'] ?? []) : [];
        $existing = $question->options()->get()->keyBy('id');

        $submittedIds = [];
        foreach (array_keys($options) as $key) {
            $id = (int) ($input['option_ids'][$key] ?? 0);
            if ($id) {
                $submittedIds[] = $id;
            }
        }

        // Сначала удаляем лишние: так освобождаются тексты для уникального индекса
        $existing->except($submittedIds)->each->delete();

        $position = 0;
        foreach ($options as $key => $text) {
            $position++;
            $id = (int) ($input['option_ids'][$key] ?? 0);
            $option = $id ? $existing->get($id) : null;

            if ($option) {
                $option->update(['text' => trim($text), 'position' => $position]);
            } else {
                $question->options()->create(['text' => trim($text), 'position' => $position]);
            }
        }
    }

    // ---------- Статусы ----------

    /** @throws PollStatusException */
    public function changeStatus(Poll $poll, string $target): void
    {
        $transitions = [
            Poll::STATUS_DRAFT     => [Poll::STATUS_PUBLISHED],
            Poll::STATUS_PUBLISHED => [Poll::STATUS_CLOSED],
            Poll::STATUS_CLOSED    => [Poll::STATUS_PUBLISHED],
        ];

        if (! in_array($target, $transitions[$poll->status] ?? [], true)) {
            throw new PollStatusException('Недопустимый переход статуса. Порядок: черновик → опубликован → закрыт; вернуть опрос в черновик нельзя.');
        }

        if ($target === Poll::STATUS_PUBLISHED) {
            if ($poll->status === Poll::STATUS_CLOSED && $poll->ends_at && $poll->ends_at->lte(now())) {
                throw new PollStatusException('Закрытый опрос нельзя опубликовать снова: дата окончания уже наступила. Измените или уберите дату окончания.');
            }

            $problems = $this->publishProblems($poll);
            if ($problems) {
                throw new PollStatusException('Нельзя опубликовать опрос. ' . implode(' ', $problems));
            }
        }

        $poll->status = $target;
        $poll->save();
    }

    private function publishProblems(Poll $poll): array
    {
        $questions = $poll->questions()->with('options')->get();

        if ($questions->isEmpty()) {
            return ['В опросе нет вопросов.'];
        }

        $problems = [];

        foreach ($questions as $n => $q) {
            $count = $q->options->count();
            $unique = $q->options->pluck('text')->map(fn ($t) => mb_strtolower($t))->unique()->count() === $count;

            $valid = match ($q->type) {
                'single'   => $count >= 2 && $count <= 6 && $unique,
                'multiple' => $count >= 2 && $count <= 6 && $unique
                    && (int) $q->min_choices >= 1
                    && (int) $q->max_choices >= (int) $q->min_choices
                    && (int) $q->max_choices <= $count,
                'scale'    => in_array((int) $q->scale_max, [5, 10], true) && $count === 0,
                'text'     => $count === 0,
                default    => false,
            };

            if (! $valid) {
                $problems[] = 'Вопрос №' . ($n + 1) . ' не соответствует правилам своего типа.';
            }
        }

        return $problems;
    }

    // ---------- Копирование ----------

    public function copy(Poll $poll): Poll
    {
        return DB::transaction(function () use ($poll) {
            $copy = new Poll([
                'category_id' => $poll->category_id,
                'title'       => $this->copyTitle($poll->title),
                'description' => $poll->description,
                'starts_at'   => $poll->starts_at,
                'ends_at'     => $poll->ends_at,
            ]);
            $copy->status = Poll::STATUS_DRAFT;
            $copy->save();

            // Копируются вопросы и варианты; короткие ссылки и ответы не копируются
            foreach ($poll->questions()->with('options')->get() as $question) {
                $newQuestion = $copy->questions()->create(
                    $question->only(['type', 'text', 'is_required', 'position', 'scale_max', 'min_choices', 'max_choices'])
                );

                foreach ($question->options as $option) {
                    $newQuestion->options()->create($option->only(['text', 'position']));
                }
            }

            return $copy;
        });
    }

    /** «Заголовок (копия)», «Заголовок (копия 2)», «Заголовок (копия 3)» и т.д. */
    private function copyTitle(string $title): string
    {
        $n = 1;

        do {
            $suffix = $n === 1 ? ' (копия)' : " (копия $n)";
            $candidate = mb_substr($title, 0, 255 - mb_strlen($suffix)) . $suffix;
            $n++;
        } while (Poll::where('title', $candidate)->exists());

        return $candidate;
    }
}