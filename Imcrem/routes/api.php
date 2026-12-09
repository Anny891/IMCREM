<?php

use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [TokenController::class, 'store'])
    ->middleware('throttle:auth.login')
    ->name('api.login');

Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'throttle:api'])->group(function (): void {
    Route::get('/me', [TokenController::class, 'me'])->name('api.me');
});

Route::post('/logout', [TokenController::class, 'destroy'])
    ->middleware(['auth:sanctum', 'throttle:api'])
    ->name('api.logout');
