<?php

it('prunes expired mobile sign-in tokens every day', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('sanctum:prune-expired --hours=24')
        ->assertSuccessful();
});
