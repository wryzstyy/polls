<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class Tz
{
    public static function name(): string
    {
        return config('app.display_timezone');
    }

    /** Введённое в часовом поясе варианта время → UTC для БД. */
    public static function toUtc(?string $local): ?Carbon
    {
        return $local ? Carbon::parse($local, self::name())->utc() : null;
    }

    /** UTC из БД → строка в часовом поясе варианта. */
    public static function show(?CarbonInterface $utc, string $format = 'd.m.Y H:i'): string
    {
        return $utc ? $utc->copy()->setTimezone(self::name())->format($format) : '—';
    }

    /** Значение для поля datetime-local. */
    public static function inputValue(?CarbonInterface $utc): string
    {
        return $utc ? $utc->copy()->setTimezone(self::name())->format('Y-m-d\TH:i') : '';
    }
}