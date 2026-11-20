<?php

use App\Enums\Role;
use App\Models\User;

it('creates a platform owner from the console', function () {
    $this->artisan('platform:create-owner')
        ->expectsQuestion('Full name', 'Platform Owner')
        ->expectsQuestion('Email address', 'owner@example.com')
        ->expectsQuestion('Password (min 10 chars, upper & lower case, a number)', 'StrongPass123')
        ->assertSuccessful();

    $owner = User::withoutGlobalScopes()->firstWhere('email', 'owner@example.com');
    expect($owner->role)->toBe(Role::PlatformOwner)->and($owner->school_id)->toBeNull();
});

it('refuses a weak password', function () {
    $this->artisan('platform:create-owner')
        ->expectsQuestion('Full name', 'X')
        ->expectsQuestion('Email address', 'x@example.com')
        ->expectsQuestion('Password (min 10 chars, upper & lower case, a number)', 'weak')
        ->assertFailed();

    expect(User::withoutGlobalScopes()->count())->toBe(0);
});
