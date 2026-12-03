<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnswerOption extends Model
{
    public $timestamps = false;

    protected $fillable = ['response_answer_id', 'option_id', 'option_text'];

    public function answer()
    {
        return $this->belongsTo(ResponseAnswer::class, 'response_answer_id');
    }
}
