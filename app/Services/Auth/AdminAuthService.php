<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AdminAuthService
{
    public function __construct(private LoginAttemptLimiter $limiter)
    {
    }

    /** @throws ValidationException */
    public function login(string $login, string $password, string $ip): void
    {
        $this->failIfLocked($login, $ip);

        if (! Auth::attempt(['login' => $login, 'password' => $password])) {
            $this->limiter->registerFailure($login, $ip);
            $this->failIfLocked($login, $ip); // пятая ошибка сразу показывает блокировку

            throw ValidationException::withMessages(['login' => 'Неверный логин или пароль.']);
        }

        $this->limiter->clear($login, $ip);
    }

    private function failIfLocked(string $login, string $ip): void
    {
        $left = $this->limiter->secondsLeft($login, $ip);

        if ($left > 0) {
            throw ValidationException::withMessages([
                'login' => "Слишком много неудачных попыток. Повторите через {$left} сек.",
            ]);
        }
    }
}