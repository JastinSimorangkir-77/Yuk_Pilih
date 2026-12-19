<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->name('api.auth.login');

    Route::middleware(['auth:api'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('api.auth.logout');
        Route::post('me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::post('reset_password', [AuthController::class, 'resetPassword'])->name('api.auth.reset_password');
    });
});
