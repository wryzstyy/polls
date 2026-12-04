<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Auditable;

class PollQuestion extends Model
{
    use Auditable;
    public const TYPES = ['single', 'multiple', 'scale', 'text'];

    protected $fillable = [
        'poll_id', 'type', 'text', 'is_required', 'position',
        'scale_max', 'min_choices', 'max_choices',
    ];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }

    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }

    public function options()
    {
        return $this->hasMany(QuestionOption::class, 'question_id')->orderBy('position');
    }
}
