<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UpdateController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WeeklyReportController;

Route::redirect('/', '/dashboard');
Route::view('/login', 'auth', ['connect' => false])->name('login');
Route::get('/auth/google', [GoogleController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleController::class, 'callback']);

Route::get('/webhooks/whatsapp', [\App\Http\Controllers\WhatsAppWebhookController::class, 'verify']);
Route::post('/webhooks/whatsapp', [\App\Http\Controllers\WhatsAppWebhookController::class, 'receive']);

Route::middleware('auth')->group(function () {
    Route::view('/connect', 'auth', ['connect' => true]);
    Route::get('/auth/google/connect', [GoogleController::class, 'connect']);

    Route::get('/dashboard', [UpdateController::class, 'show']);
    Route::post('/update/generate', [UpdateController::class, 'generate'])->name('update.generate');
    Route::post('/update/confirm', [UpdateController::class, 'confirm'])->name('update.confirm');

    Route::get('/team', [TeamController::class, 'index']);
    Route::post('/team/suggest', [TeamController::class, 'suggest']);

    Route::get('/admin', [AdminController::class, 'index']);
    Route::post('/admin/teams', [AdminController::class, 'storeTeam']);
    Route::post('/admin/teams/{team}/members', [AdminController::class, 'addMember']);
    Route::post('/admin/teams/{team}/lead', [AdminController::class, 'setLead']);
    Route::delete('/admin/teams/{team}/members/{user}', [AdminController::class, 'removeMember']);

    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect('/login');
    });

    Route::get('/settings', [\App\Http\Controllers\SettingController::class, 'edit']);
    Route::post('/settings', [\App\Http\Controllers\SettingController::class, 'update']);

    Route::patch('/blockers/{blocker}', [\App\Http\Controllers\BlockerController::class, 'update']);

    Route::get('/team/meeting', [\App\Http\Controllers\MeetingController::class, 'index']);
    Route::post('/action-items', [\App\Http\Controllers\MeetingController::class, 'store']);
    Route::patch('/action-items/{item}', [\App\Http\Controllers\MeetingController::class, 'done']);

    Route::get('/weekly-report', [WeeklyReportController::class, 'index']);
    Route::post('/weekly-report/{team}', [WeeklyReportController::class, 'generate']);
    Route::put('/weekly-reports/{report}', [WeeklyReportController::class, 'update']);
    Route::get('/weekly-reports/{report}/pdf', [WeeklyReportController::class, 'pdf']);

    Route::get('/ask', [\App\Http\Controllers\AskController::class, 'index']);
    Route::post('/ask', [\App\Http\Controllers\AskController::class, 'ask'])->middleware('throttle:10,1');

    Route::post('/admin/teams/{team}/repositories', [AdminController::class, 'repositories']);
    Route::post('/admin/users/{user}/github', [AdminController::class, 'githubUsername']);

    Route::get('/blockers', [\App\Http\Controllers\BlockerController::class, 'index']);
    Route::patch('/blockers/{blocker}', [\App\Http\Controllers\BlockerController::class, 'update']);
    Route::delete('/blockers/{blocker}', [\App\Http\Controllers\BlockerController::class, 'destroy']);
});