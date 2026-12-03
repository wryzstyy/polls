<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Auditable;

class Category extends Model
{
    use Auditable;
    protected $fillable = ['title'];

    public function polls()
    {
        return $this->hasMany(Poll::class);
    }
}