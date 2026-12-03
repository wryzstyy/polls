<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionOption extends Model
{
    protected $fillable = ['question_id', 'text', 'position'];

    public function question()
    {
        return $this->belongsTo(PollQuestion::class, 'question_id');
    }
}
