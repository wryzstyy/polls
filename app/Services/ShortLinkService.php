<?php

namespace App\Services;

use App\Exceptions\ShortCodeGenerationException;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Support\Tz;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;

class ShortLinkService
{
    public const MAX_ATTEMPTS = 5;

    public function __construct(private ShortCodeGenerator $generator)
    {
    }

    public function paginate(Poll $poll): LengthAwarePaginator
    {
        return $poll->shortLinks()
            ->withCount('responses') // завершённые прохождения одним подзапросом, без N+1
            ->orderByDesc('id')
            ->paginate(20);
    }

    /** @throws ShortCodeGenerationException */
    public function create(Poll $poll, array $data): ShortLink
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                return $poll->shortLinks()->create([
                    'code'            => $this->generator->generate(),
                    'name'            => $data['name'],
                    'max_completions' => $data['max_completions'] ?? null,
                    'expires_at'      => Tz::toUtc($data['expires_at'] ?? null),
                    'is_active'       => true,
                ]);
            } catch (UniqueConstraintViolationException) {
                // Коллизия кода (уникальный индекс, включая удалённые ссылки): пробуем ещё раз
            }
        }

        throw new ShortCodeGenerationException('Не удалось сгенерировать уникальный код ссылки. Попробуйте ещё раз.');
    }

    public function toggle(ShortLink $link): ShortLink
    {
        $link->update(['is_active' => ! $link->is_active]);

        return $link;
    }

    public function delete(ShortLink $link): void
    {
        $link->delete(); // мягкое удаление: код остаётся занятым, ответы не теряются
    }
}