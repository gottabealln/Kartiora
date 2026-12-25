<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('subscriptions:enforce-grace')->daily();
Schedule::command('support:run-maintenance')->everyFifteenMinutes();
Schedule::command('support:run-maintenance --weekly-digest')->weeklyOn(1, '09:00');
