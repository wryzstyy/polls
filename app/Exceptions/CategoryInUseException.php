<?php

namespace App\Exceptions;

use App\Support\Plural;
use RuntimeException;

class CategoryInUseException extends RuntimeException
{
    public function __construct(public readonly int $pollsCount)
    {
        parent::__construct(sprintf(
            'Нельзя удалить категорию: в ней %d %s (включая удалённые).',
            $pollsCount,
            Plural::ru($pollsCount, ['опрос', 'опроса', 'опросов'])
        ));
    }
}