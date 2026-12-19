<?php

use App\Http\Controllers\Api\PollController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'force.password'])->group(function () {
    Route::get('poll', [PollController::class, 'index'])->name('v1.api.poll.index');
    Route::get('poll/{poll_id}', [PollController::class, 'show'])->whereNumber('poll_id')->name('v1.api.poll.show');

    Route::middleware(['role:admin'])->group(function () {
        Route::post('poll', [PollController::class, 'store'])->name('v1.api.poll.store');
        Route::delete('poll/{poll_id}', [PollController::class, 'destroy'])->whereNumber('poll_id')->name('v1.api.poll.destroy');
    });

    Route::middleware(['role:user'])->group(function () {
        Route::post('poll/{poll_id}/vote/{choice_id}', [PollController::class, 'vote'])
            ->whereNumber(['poll_id', 'choice_id'])
            ->name('v1.api.poll.vote');
    });
});
