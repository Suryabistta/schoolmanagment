<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Tenancy\UserScope;
use Illuminate\Support\Facades\DB;

const TWO_FACTOR_RESET_QUESTION = 'Turn off two-factor sign-in for this account and sign it out everywhere?';

/** The account as stored now, whichever school it belongs to. */
function storedAccount(User $user): User
{
    return User::withoutGlobalScope(UserScope::class)->findOrFail($user->id);
}

it('turns off a platform owner\'s two-factor sign-in after confirmation, signs them out everywhere and records it', function () {
    config(['session.driver' => 'database']);
    $owner = platformOwner(['email' => 'owner@example.com']);
    $owner->createToken('mobile');
    DB::table('sessions')->insert(['id' => str_repeat('o', 40), 'user_id' => $owner->id, 'payload' => '', 'last_activity' => now()->timestamp]);
    $rememberToken = storedAccount($owner)->getRememberToken();

    $this->artisan('two-factor:reset', ['email' => 'Owner@Example.com'])
        ->expectsConfirmation(TWO_FACTOR_RESET_QUESTION, 'yes')
        ->assertSuccessful();

    $stored = storedAccount($owner);
    expect($stored->hasTwoFactorEnabled())->toBeFalse()
        ->and($stored->two_factor_recovery_codes)->toBeNull()
        ->and($stored->getRememberToken())->not->toBe($rememberToken)
        ->and($stored->tokens()->count())->toBe(0);
    $this->assertDatabaseMissing('sessions', ['user_id' => $owner->id]);
    $entry = AuditLog::where('action', 'two_factor.reset')->sole();
    expect($entry->school_id)->toBeNull()
        ->and($entry->auditable_id)->toBe($owner->id)
        ->and($entry->user_id)->toBeNull();
});

it('changes nothing when the confirmation is declined', function () {
    $owner = platformOwner(['email' => 'owner@example.com']);

    $this->artisan('two-factor:reset', ['email' => 'owner@example.com'])
        ->expectsConfirmation(TWO_FACTOR_RESET_QUESTION, 'no')
        ->assertFailed();

    expect(storedAccount($owner)->hasTwoFactorEnabled())->toBeTrue()
        ->and(AuditLog::where('action', 'two_factor.reset')->exists())->toBeFalse();
});

it('refuses to run unattended without --force, and runs with it', function () {
    $owner = platformOwner(['email' => 'owner@example.com']);

    $this->artisan('two-factor:reset', ['email' => 'owner@example.com', '--no-interaction' => true])->assertFailed();
    expect(storedAccount($owner)->hasTwoFactorEnabled())->toBeTrue();

    $this->artisan('two-factor:reset', ['email' => 'owner@example.com', '--force' => true])->assertSuccessful();
    expect(storedAccount($owner)->hasTwoFactorEnabled())->toBeFalse();
});

it('records a school account\'s reset in that school\'s audit log', function () {
    $admin = User::factory()->withTwoFactor()->create(['role' => 'school_admin', 'email' => 'head@test.np']);

    $this->artisan('two-factor:reset', ['email' => 'head@test.np', '--force' => true])->assertSuccessful();

    expect(storedAccount($admin)->hasTwoFactorEnabled())->toBeFalse()
        ->and(AuditLog::where('action', 'two_factor.reset')->sole()->school_id)->toBe($this->school->id);
});

it('fails for an unknown email and does nothing for an account without two-factor', function () {
    editor(['email' => 'editor@test.np']);

    $this->artisan('two-factor:reset', ['email' => 'nobody@test.np', '--force' => true])->assertFailed();
    $this->artisan('two-factor:reset', ['email' => 'editor@test.np', '--force' => true])
        ->expectsOutputToContain('already off')
        ->assertSuccessful();

    expect(AuditLog::where('action', 'two_factor.reset')->exists())->toBeFalse();
});
