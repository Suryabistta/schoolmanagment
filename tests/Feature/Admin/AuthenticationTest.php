<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use App\Tenancy\CurrentSchool;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('shows the login page', function () {
    $this->get('/admin/login')->assertOk()->assertSee('Sign in');
});

it('redirects guests away from admin pages', function (string $uri) {
    $this->get($uri)->assertRedirect('/admin/login');
})->with(['/admin', '/admin/settings']);

it('logs in an active user and records it', function () {
    $user = editor(['email' => 'staff@example.com']);

    $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password'])
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull()
        ->and(AuditLog::where('action', 'login')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('rejects a wrong password', function () {
    editor(['email' => 'staff@example.com']);

    $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'wrong'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('checks one password hash whether or not an account matches, so timing does not reveal accounts', function (string $login) {
    editor(['email' => 'staff@example.com']);
    editor(['email' => 'old@example.com', 'is_active' => false]);
    app('auth')->forgetGuards();
    Hash::shouldReceive('check')->once()->andReturnFalse();

    $this->post('/admin/login', ['email' => $login, 'password' => 'wrong'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);
})->with([
    'an account with a wrong password' => 'staff@example.com',
    'no account' => 'nobody@example.com',
    'a deactivated account' => 'old@example.com',
    'an unknown mobile number' => '9841234567',
]);

it('does not let a deactivated user log in', function () {
    editor(['email' => 'old@example.com', 'is_active' => false]);

    $this->post('/admin/login', ['email' => 'old@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('signs out a user deactivated during their session', function () {
    $user = editor();
    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $this->get('/admin')->assertRedirect('/admin/login');
    $this->assertGuest();
});

it('locks out repeated failed logins', function () {
    editor(['email' => 'staff@example.com']);

    foreach (range(1, 5) as $_) {
        $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'wrong']);
    }

    $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

/** Wrong passwords for one sign-in name, each from its own address (under the per-address limit). */
function failSignInFromManyAddresses(string $login, int $times, int $firstAddress = 1): void
{
    foreach (range($firstAddress, $firstAddress + $times - 1) as $address) {
        test()->withServerVariables(['REMOTE_ADDR' => '203.0.113.'.$address])
            ->post('/admin/login', ['email' => $login, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }
}

it('pauses an account after 20 wrong passwords spread over many addresses', function () {
    $this->freezeTime();
    editor(['email' => 'staff@example.com']);
    failSignInFromManyAddresses('Staff@Example.com', 20);

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
        ->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.throttle', ['seconds' => 900, 'minutes' => 15])]);

    $this->assertGuest();
});

it('pauses an unknown sign-in name the same way, so a pause does not reveal an account', function () {
    $this->freezeTime();
    failSignInFromManyAddresses('nobody@example.com', 20);

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
        ->post('/admin/login', ['email' => 'nobody@example.com', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.throttle', ['seconds' => 900, 'minutes' => 15])]);
});

it('starts the account count again after a successful sign-in', function () {
    $user = editor(['email' => 'staff@example.com']);
    failSignInFromManyAddresses('staff@example.com', 19);
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password'])->assertRedirect('/admin');
    $this->post('/admin/logout');
    failSignInFromManyAddresses('staff@example.com', 19, firstAddress: 100);

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.8'])
        ->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password'])
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
});

it('does not pause the account with the same mobile number at another school', function () {
    $other = $this->makeSchool('other');
    $theirs = app(CurrentSchool::class)->run($other, fn () => teacher(['email' => null, 'phone' => '9841234567']));
    teacher(['email' => null, 'phone' => '9841234567']);
    failSignInFromManyAddresses('9841234567', 20);
    $this->actAsSchool($other);

    $this->post('/admin/login', ['email' => '984-1234567', 'password' => 'password'])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($theirs);
});

it('logs out', function () {
    $this->actingAs(editor())->post('/admin/logout')->assertRedirect('/admin/login');
    $this->assertGuest();
});

it('sends a reset link that points to the admin reset page on the school\'s host', function () {
    Notification::fake();
    $user = editor();

    $this->post('/admin/forgot-password', ['email' => $user->email])->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPasswordLink::class, fn (ResetPasswordLink $n) => str_starts_with($n->url, 'http://test.localhost/admin/reset-password/')
        && str_contains($n->toMail($user)->render(), e($n->url)));
});

it('queues the reset email, encrypted, instead of sending it during the request', function () {
    Queue::fake([SendQueuedNotifications::class]);
    $user = editor();

    $this->post('/admin/forgot-password', ['email' => $user->email])->assertSessionHas('status');

    Queue::assertPushed(SendQueuedNotifications::class, fn (SendQueuedNotifications $job) => $job->notification instanceof ResetPasswordLink
        && $job->shouldBeEncrypted
        && $job->notifiables->first()->is($user));
    expect(sentMailSubjects())->toBe([]);
});

it('gives the same response for unknown emails, and sends nothing', function () {
    Queue::fake([SendQueuedNotifications::class]);

    $this->post('/admin/forgot-password', ['email' => 'nobody@example.com'])
        ->assertSessionHas('status', 'If that email belongs to an administrator, a reset link has been sent.');

    Queue::assertNotPushed(SendQueuedNotifications::class);
});

it('sends the reset email in the language its recipient chose, from the queue', function () {
    $user = editor(['locale' => 'ne']);

    $this->post('/admin/forgot-password', ['email' => $user->email])->assertSessionHas('status');

    expect(sentMailSubjects())->toBe(['Test School मा तपाईंको पासवर्ड रिसेट गर्नुहोस्']);
});

it('resets the password with a valid token', function () {
    $user = editor();
    $token = Password::createToken($user);

    $this->post('/admin/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ])->assertRedirect('/admin/login');

    expect(Hash::check('NewPassword123', $user->fresh()->password))->toBeTrue();
});

it('signs the account out of every browser and the app when the password is reset', function () {
    config(['session.driver' => 'database']);
    $user = teacher();
    $user->createToken('mobile', ['portal']);
    DB::table('sessions')->insert(['id' => str_repeat('b', 40), 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);

    $this->post('/admin/reset-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ])->assertRedirect('/admin/login');

    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    expect($user->tokens()->count())->toBe(0);
});

it('gives one error for a wrong reset link, whether or not the email has an account here', function (string $email) {
    $response = $this->post('/admin/reset-password', [
        'token' => str_repeat('a', 64),
        'email' => $email,
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ]);

    $response->assertSessionHasErrors(['email' => 'This reset link has expired or does not match that email. Ask for a new link.']);
})->with([
    'an account of this school' => fn () => editor()->email,
    'no account' => 'nobody@example.com',
    'an account of another school' => fn () => app(CurrentSchool::class)->run($this->makeSchool('other'), fn () => editor()->email),
]);

it('rejects a weak new password', function () {
    $user = editor();

    $this->post('/admin/reset-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertSessionHasErrors('password');
});

it('signs in with the mobile number however it is typed', function (string $typed) {
    $user = teacher(['email' => null, 'phone' => '9841234567']);

    $this->post('/admin/login', ['email' => $typed, 'password' => 'password'])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
})->with([
    'ten digits' => '9841234567',
    'country code and dashes' => '+977 984-1234567',
]);

it('does not sign in with another school\'s mobile number', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => teacher(['email' => null, 'phone' => '9841234567']));

    $this->post('/admin/login', ['email' => '9841234567', 'password' => 'password'])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('explains what to type when the sign-in name is neither an email nor a mobile number', function () {
    $this->post('/admin/login', ['email' => '01-5550000', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Enter your email address or your mobile number, e.g. 9841234567.']);
});

it('counts failed attempts on a mobile number together, whatever its format', function () {
    teacher(['email' => null, 'phone' => '9841234567']);

    foreach (['9841234567', '+9779841234567', '984-123-4567', '00977 9841234567', '9841 234 567'] as $typed) {
        $this->post('/admin/login', ['email' => $typed, 'password' => 'wrong']);
    }

    $this->post('/admin/login', ['email' => '9841234567', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('still asks for the two-factor code after signing in with a mobile number', function () {
    User::factory()->withTwoFactor()->create(['role' => Role::Teacher, 'email' => null, 'phone' => '9841234567']);

    $this->post('/admin/login', ['email' => '9841234567', 'password' => 'password'])->assertRedirect('/admin/two-factor-challenge');

    $this->assertGuest();
});
