<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PollResponse extends Model
{
    protected $table = 'responses';

    // is_excluded не в fillable: меняется только администратором отдельным действием
    protected $fillable = [
        'poll_id', 'short_link_id', 'form_token_id', 'submitted_at',
        'duration_seconds', 'is_suspicious', 'ip', 'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at'  => 'datetime',
            'is_suspicious' => 'boolean',
            'is_excluded'   => 'boolean',
        ];
    }

    public function poll()
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function shortLink()
    {
        return $this->belongsTo(ShortLink::class)->withTrashed();
    }

    public function answers()
    {
        return $this->hasMany(ResponseAnswer::class, 'response_id')->orderBy('question_position');
    }
}
