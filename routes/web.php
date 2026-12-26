<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\GoogleController;

Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('login');
Route::get('/auth/google/callback', [GoogleController::class, 'callback']);

use App\Http\Controllers\UpdateController;

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [UpdateController::class, 'show']);
    Route::post('/update/generate', [UpdateController::class, 'generate'])->name('update.generate');
    Route::post('/update/confirm', [UpdateController::class, 'confirm'])->name('update.confirm');
    Route::get('/team', [\App\Http\Controllers\TeamController::class, 'index']);
    Route::post('/team/suggest', [\App\Http\Controllers\TeamController::class, 'suggest']);
});

