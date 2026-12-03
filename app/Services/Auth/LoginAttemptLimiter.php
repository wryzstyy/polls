<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Cache;

class LoginAttemptLimiter
{
    public const MAX_ATTEMPTS = 5;
    public const LOCK_SECONDS = 60;

    /** Сколько секунд осталось до конца блокировки (0 — не заблокирован). */
    public function secondsLeft(string $login, string $ip): int
    {
        $until = Cache::get($this->lockKey($login, $ip));

        return $until ? max(0, $until - time()) : 0;
    }

    public function registerFailure(string $login, string $ip): void
    {
        $key = $this->counterKey($login, $ip);

        Cache::add($key, 0, now()->addMinutes(15));
        $count = Cache::increment($key);

        if ($count >= self::MAX_ATTEMPTS) {
            Cache::put($this->lockKey($login, $ip), time() + self::LOCK_SECONDS, self::LOCK_SECONDS);
            Cache::forget($key);
        }
    }

    public function clear(string $login, string $ip): void
    {
        Cache::forget($this->counterKey($login, $ip));
        Cache::forget($this->lockKey($login, $ip));
    }

    private function id(string $login, string $ip): string
    {
        return sha1(mb_strtolower(trim($login)) . '|' . $ip);
    }

    private function counterKey(string $login, string $ip): string
    {
        return 'login_fail:' . $this->id($login, $ip);
    }

    private function lockKey(string $login, string $ip): string
    {
        return 'login_lock:' . $this->id($login, $ip);
    }
}