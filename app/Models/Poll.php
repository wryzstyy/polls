<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\Auditable;

class Poll extends Model
{
    use SoftDeletes, Auditable;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';
    public const MODE_FULL = 'full';
    public const MODE_STRUCTURE_LOCKED = 'structure_locked';
    public const MODE_TEXTS_ONLY = 'texts_only';

    protected $fillable = ['category_id', 'title', 'description', 'starts_at', 'ends_at'];
    // status намеренно не в $fillable: меняется только через сервис

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function questions()
    {
        return $this->hasMany(PollQuestion::class)->orderBy('position');
    }

    public function shortLinks()
    {
        return $this->hasMany(ShortLink::class);
    }

    public function responses()
    {
        return $this->hasMany(PollResponse::class);
    }

    public function statusLabel(): string
    {
    return match ($this->status) {
        self::STATUS_PUBLISHED => 'Опубликован',
        self::STATUS_CLOSED    => 'Закрыт',
        default                => 'Черновик',
    };
    }

    public function editMode(): string
{
    if ($this->status === self::STATUS_DRAFT) {
        return self::MODE_FULL;
    }

    // исключённые прохождения тоже считаются: ответы на вопросы уже существуют
    return $this->responses()->exists() ? self::MODE_TEXTS_ONLY : self::MODE_STRUCTURE_LOCKED;
}
}
