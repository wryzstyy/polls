<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResponseAnswer extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'response_id', 'question_id', 'question_text', 'question_type',
        'question_position', 'answer_text', 'scale_value',
    ];

    public function response()
    {
        return $this->belongsTo(PollResponse::class, 'response_id');
    }

    public function options()
    {
        return $this->hasMany(AnswerOption::class, 'response_answer_id');
    }
}
