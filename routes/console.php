<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Requires one cron entry on the server: * * * * * php artisan schedule:run
Schedule::command('push:send-scheduled')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('schools:check-trials')->dailyAt('06:00')->withoutOverlapping();
Schedule::command('fees:send-reminders')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('backup:database')->dailyAt('01:30')->withoutOverlapping();
Schedule::command('backup:files')->dailyAt('02:00')->withoutOverlapping();
