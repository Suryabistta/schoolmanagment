<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

it('prunes expired mobile sign-in tokens every day', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('sanctum:prune-expired --hours=24')
        ->assertSuccessful();
});

it('ends support sessions whose browser was closed every five minutes', function () {
    $event = collect(app(Schedule::class)->events())->sole(fn (Event $event) => str_contains((string) $event->command, 'support:end-expired'));

    expect($event->expression)->toBe('*/5 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
