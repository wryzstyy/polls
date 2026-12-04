<?php

namespace App\Models;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class QuestionOption extends Model
{
    use Auditable;
    protected $fillable = ['question_id', 'text', 'position'];

    public function question()
    {
        return $this->belongsTo(PollQuestion::class, 'question_id');
    }
}
