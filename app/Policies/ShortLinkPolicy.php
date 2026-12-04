<?php

namespace App\Policies;

use App\Models\ShortLink;
use App\Models\User;

class ShortLinkPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, ShortLink $link): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, ShortLink $link): bool
    {
        return $user->isAdmin();
    }
}