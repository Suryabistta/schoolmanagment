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
// The evening before a parent–teacher meeting: each booked family's time (push).
Schedule::command('meetings:send-reminders')->dailyAt('17:00')->withoutOverlapping();
Schedule::command('backup:database')->dailyAt('01:30')->withoutOverlapping();
Schedule::command('backup:files')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('fees:reconcile-online')->everyFifteenMinutes()->withoutOverlapping(30);
// Mobile sign-in tokens expire after 90 days (config/sanctum.php); delete them a day after they do.
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('03:00');
// Support sessions past their 30 minutes whose browser was closed: record the end and sign them out.
Schedule::command('support:end-expired')->everyFiveMinutes()->withoutOverlapping();
// Data lifecycle (docs/03-SAAS-ARCHITECTURE.md §11): expired school exports, closed schools past their grace
// period, and (only once DELETED_STUDENT_RETENTION_DAYS is set) the personal data of long-deleted students.
Schedule::command('data:prune-exports')->dailyAt('03:30')->withoutOverlapping();
Schedule::command('schools:purge-closed')->dailyAt('04:00')->withoutOverlapping(180)->onOneServer();
Schedule::command('students:purge-deleted')->dailyAt('04:30')->withoutOverlapping();
