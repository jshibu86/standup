<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use App\Jobs\GenerateUpdate;
use App\Models\GoogleAccount;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    GoogleAccount::pluck('user_id')->each(fn ($id) => GenerateUpdate::dispatch($id));
})->name('morning-standup')->everyMinute();

Schedule::call(function () {
    \App\Models\Team::pluck('id')->each(fn ($id) => \App\Jobs\BuildWeeklyReport::dispatch($id));
})->name('weekly-report')->fridays()->at('17:00');