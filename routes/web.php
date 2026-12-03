<?php

use App\Http\Controllers\Admin\AuthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        // Просмотр: доступен администратору и аналитику
        Route::view('/', 'admin.dashboard')->name('dashboard');

        // Любые изменяющие действия: только администратор (иначе 403)
        Route::middleware('can:manage')->group(function () {
            // сюда добавим создание, редактирование и удаление
        });
    });
});