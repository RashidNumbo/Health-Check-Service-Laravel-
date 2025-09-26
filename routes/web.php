<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HealthController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/health', [HealthController::class, 'index']);
Route::get('/health/history', [HealthController::class, 'history']);
Route::post('/health/check', [HealthController::class, 'check']);