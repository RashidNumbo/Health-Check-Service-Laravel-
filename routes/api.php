<?php


use App\Http\Controllers\HealthController;
use Illuminate\Http\Middleware\Auth\Authenticate;
use Illuminate\Support\Facades\Route;

Route::prefix('health')->group(function () {
    Route::get('/', [HealthController::class, 'index']);
    Route::post('/check', [HealthController::class, 'check']);
    Route::get('/history', [HealthController::class, 'history']);
});