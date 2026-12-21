<?php

use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\PollController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth('web')->check()
        ? redirect()->route('polls.index')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::middleware('auth:web')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/password/force', [AuthController::class, 'showForcePassword'])->name('password.force');
    Route::post('/password/force', [AuthController::class, 'updateForcePassword'])->name('password.force.update');

    Route::middleware('force.password')->group(function () {
        Route::get('/polls', [PollController::class, 'index'])->name('polls.index');
        Route::get('/results', [PollController::class, 'results'])->name('polls.results');

        Route::get('/profile', [AuthController::class, 'showProfile'])->name('profile.show');
        Route::post('/profile/password', [AuthController::class, 'updateProfilePassword'])->name('profile.password');

        Route::middleware('role:admin')->group(function () {
            Route::get('/polls/create', [PollController::class, 'create'])->name('polls.create');
            Route::post('/polls', [PollController::class, 'store'])->name('polls.store');
            Route::delete('/polls/{poll}', [PollController::class, 'destroy'])->name('polls.destroy');
            Route::get('/polls/{poll}/export-word', [PollController::class, 'exportWord'])->name('polls.export');

            Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users');
            Route::post('/admin/users', [AdminController::class, 'storeUser'])->name('admin.users.store');
            Route::put('/admin/users/{user}', [AdminController::class, 'updateUser'])->name('admin.users.update');
            Route::post('/admin/users/import', [AdminController::class, 'importUsersCsv'])->name('admin.users.import');
            Route::get('/admin/users/template-csv', [AdminController::class, 'downloadCsvTemplate'])->name('admin.users.template');
            Route::post('/admin/users/{user}/reset-password', [AdminController::class, 'resetUserPassword'])->name('admin.users.reset');
            Route::delete('/admin/users/{user}', [AdminController::class, 'destroyUser'])->name('admin.users.destroy');
        });

        Route::get('/polls/{poll}', [PollController::class, 'show'])->name('polls.show');
        Route::post('/polls/{poll}/vote', [PollController::class, 'vote'])->name('polls.vote');
    });
});
