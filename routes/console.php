<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Requires one cron entry on the server: * * * * * php artisan schedule:run
\Illuminate\Support\Facades\Schedule::command('push:send-scheduled')->everyFiveMinutes()->withoutOverlapping();
