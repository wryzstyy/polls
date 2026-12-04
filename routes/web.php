<?php

use App\Http\Controllers\Admin\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PollController;

Route::redirect('/', '/admin');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('polls/trashed', [PollController::class, 'trashed'])->name('polls.trashed');
        Route::post('polls/{poll}/copy', [PollController::class, 'copy'])->name('polls.copy');
        Route::post('polls/{poll}/status', [PollController::class, 'changeStatus'])->name('polls.status');
        Route::resource('polls', PollController::class)->except('show');
        // Просмотр: доступен администратору и аналитику
        Route::view('/', 'admin.dashboard')->name('dashboard');
        Route::resource('categories', CategoryController::class)->except('show');
        // Любые изменяющие действия: только администратор (иначе 403)
        Route::middleware('can:manage')->group(function () {
            // сюда добавим создание, редактирование и удаление
        });
    });
});