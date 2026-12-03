<?php

namespace App\Support;

class Plural
{
    /** Plural::ru(3, ['опрос', 'опроса', 'опросов']) => 'опроса' */
    public static function ru(int $n, array $forms): string
    {
        $n = abs($n) % 100;
        $last = $n % 10;

        if ($n > 10 && $n < 20) {
            return $forms[2];
        }
        if ($last > 1 && $last < 5) {
            return $forms[1];
        }
        if ($last === 1) {
            return $forms[0];
        }

        return $forms[2];
    }
}