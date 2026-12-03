<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormToken extends Model
{
    protected $fillable = ['short_link_id', 'token', 'issued_at', 'used_at'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'used_at' => 'datetime'];
    }

    public function shortLink()
    {
        return $this->belongsTo(ShortLink::class)->withTrashed();
    }
}
