<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_ANALYST = 'analyst';

    protected $fillable = ['login'];          // role и password назначаются только вручную/сидером
    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function apiTokens()
    {
        return $this->hasMany(ApiToken::class);
    }
}