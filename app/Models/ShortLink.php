<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    use SoftDeletes;

    protected $fillable = ['poll_id', 'code', 'name', 'max_completions', 'expires_at', 'is_active'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function poll()
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function responses()
    {
        return $this->hasMany(PollResponse::class);
    }
}
