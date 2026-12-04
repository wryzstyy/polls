<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    use SoftDeletes, Auditable;

    protected $fillable = [
        'poll_id', 'code', 'name', 'max_completions', 'expires_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_active'  => 'boolean',
        ];
    }

    public function poll()
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function responses()
    {
        return $this->hasMany(PollResponse::class);
    }

    public function fullUrl(): string
    {
        return url('/' . $this->code);
    }

    /** Завершённые прохождения: берём из withCount, иначе считаем отдельным запросом. */
    public function completions(): int
    {
        return (int) ($this->responses_count ?? $this->responses()->count());
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) {
            return 'неактивна';
        }
        if ($this->expires_at && $this->expires_at->lte(now())) {
            return 'истёк срок';
        }
        if ($this->max_completions !== null && $this->completions() >= $this->max_completions) {
            return 'лимит исчерпан';
        }

        return 'активна';
    }

    /** Конверсия с одним знаком после запятой; при 0 переходов — null (показываем «—»). */
    public function conversion(): ?string
    {
        if ($this->visits_count < 1) {
            return null;
        }

        return number_format($this->completions() / $this->visits_count * 100, 1, ',', '') . ' %';
    }

    /** Остаток лимита; null — лимита нет. */
    public function remaining(): ?int
    {
        return $this->max_completions === null
            ? null
            : max(0, $this->max_completions - $this->completions());
    }
}