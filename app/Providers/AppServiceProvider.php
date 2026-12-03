<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Право на любые изменяющие действия есть только у администратора
        Gate::define('manage', fn (User $user) => $user->isAdmin());
    }
}