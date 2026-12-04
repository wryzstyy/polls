<?php

namespace App\Services;

class ShortCodeGenerator
{
    public const LENGTH = 6;
    public const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';

    public function generate(): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)]; // криптостойкий ГСЧ
        }

        return $code;
    }
}