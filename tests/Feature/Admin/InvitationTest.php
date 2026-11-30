<?php

use App\Jobs\SendAccountInvitationSms;
use App\Mail\AccountInvitation;
use App\Models\SchoolDomain;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\AccountInvitations;
use App\Services\ModuleManager;
use App\Services\Sms\MockSmsDriver;
use App\Tenancy\CurrentSchool;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

/** Path and query of a "set your password" link (requests in tests go to the same host). */
function invitationPath(string $link): string
{
    return parse_url($link, PHP_URL_PATH).'?'.parse_url($link, PHP_URL_QUERY);
}

it('emails a set-your-password link instead of asking the admin for a password', function () {
    Mail::fake();

    $this->actingAs(schoolAdmin())->post('/admin/users', ['name' => 'Gita Sharma', 'email' => 'gita@example.com', 'role' => 'teacher', 'password_setup' => 'invite'])
        ->assertRedirect('/admin/users')
        ->assertSessionHas('success', 'Account created for Gita Sharma. A sign-in link was sent by email.');

    $user = User::firstWhere('email', 'gita@example.com');
    expect($user->invited_at)->not->toBeNull()->and($user->must_change_password)->toBeFalse();
    Mail::assertQueued(AccountInvitation::class, fn (AccountInvitation $mail) => $mail->hasTo('gita@example.com')
        && str_contains($mail->link, '/admin/invitation/'.$user->id));
});

it('keeps the emailed sign-in link encrypted while it waits in the queue', function () {
    Queue::fake([SendQueuedMailable::class]);

    $this->actingAs(schoolAdmin())->post('/admin/users', ['name' => 'Gita Sharma', 'email' => 'gita@example.com', 'role' => 'teacher', 'password_setup' => 'invite'])
        ->assertRedirect('/admin/users');

    Queue::assertPushed(SendQueuedMailable::class, fn (SendQueuedMailable $job) => $job->mailable instanceof AccountInvitation && $job->shouldBeEncrypted);
});

it('texts the link to a teacher who has only a mobile number, keeping it out of the SMS log', function () {
    Queue::fake([SendAccountInvitationSms::class]);

    $this->actingAs(schoolAdmin())->post('/admin/users', ['name' => 'Hari Thapa', 'phone' => '+977 984-1234567', 'role' => 'teacher', 'password_setup' => 'invite'])
        ->assertSessionHas('success', 'Account created for Hari Thapa. A sign-in link was sent by SMS.');

    $user = User::firstWhere('phone', '9841234567');
    $sms = SmsLog::where('purpose', 'account_invitation')->sole();
    expect($user->email)->toBeNull()
        ->and($sms->recipient_phone)->toBe('9841234567')
        ->and($sms->status)->toBe('queued')
        ->and($sms->message)->toContain('[sign-in link]')->not->toContain('/admin/invitation/');
    Queue::assertPushed(SendAccountInvitationSms::class, fn (SendAccountInvitationSms $job) => $job->smsLogId === $sms->id
        && str_contains($job->message, '/admin/invitation/'.$user->id.'?'));
});

it('sends the whole link to the gateway while the SMS log keeps it hidden', function () {
    MockSmsDriver::flush();
    $log = SmsLog::create(['recipient_phone' => '9841234567', 'message' => 'Test School: set your password here: [sign-in link]', 'gateway' => 'mock', 'status' => 'queued', 'purpose' => 'account_invitation']);

    runAsWorker(new SendAccountInvitationSms($this->school->id, $log->id, 'Test School: set your password here: https://test.localhost/admin/invitation/1?v=abc'));

    expect(MockSmsDriver::$sentMessages)->toBe([['phone' => '9841234567', 'message' => 'Test School: set your password here: https://test.localhost/admin/invitation/1?v=abc']])
        ->and($log->fresh())->status->toBe('sent')->message->toBe('Test School: set your password here: [sign-in link]');
});

it('does not set a password through a link while the browser is in a support session', function () {
    $user = teacher(['email' => 'gita@example.com']);
    $user->forceFill(['invited_at' => now()])->save();
    $link = invitationPath(app(AccountInvitations::class)->link($user));
    schoolAdmin();
    $owner = platformOwner();
    $this->actAsConsole();
    $support = $this->actingAs($owner)->post('/schools/'.$this->school->id.'/support')->headers->get('Location');
    $this->actAsSchool($this->school);
    auth()->logout();
    $this->get(invitationPath($support))->assertRedirect(route('admin.dashboard'));

    $this->post($link, ['password' => 'Support12345', 'password_confirmation' => 'Support12345'])
        ->assertSessionHasErrors(['password' => 'Support sessions are read-only: no password was set. End the support session to use this link.']);

    expect(Hash::check('Support12345', $user->fresh()->password))->toBeFalse()
        ->and($user->fresh()->invited_at)->not->toBeNull();
});

it('ends the link when the admin corrects the email or number it was sent to', function (array $correction) {
    $admin = schoolAdmin();
    $user = teacher(['email' => 'wrong@example.com', 'phone' => '9841234567']);
    $user->forceFill(['invited_at' => now()])->save();
    $link = invitationPath(app(AccountInvitations::class)->link($user));
    $this->actingAs($admin)->put("/admin/users/{$user->id}", ['name' => $user->name, 'email' => 'wrong@example.com', 'phone' => '9841234567', 'role' => 'teacher', 'is_active' => 1, ...$correction])
        ->assertRedirect('/admin/users');
    auth()->logout();

    $this->post($link, ['password' => 'Stranger12345', 'password_confirmation' => 'Stranger12345'])
        ->assertForbidden()->assertSee('This link no longer works');

    expect(Hash::check('Stranger12345', $user->fresh()->password))->toBeFalse();
})->with([
    'email corrected' => [['email' => 'right@example.com']],
    'mobile number corrected' => [['phone' => '9851234567']],
]);

it('refuses a phone-only invitation when the school has no SMS', function () {
    app(ModuleManager::class)->override(current_school(), 'messaging', false);

    $this->actingAs(schoolAdmin())->post('/admin/users', ['name' => 'Hari Thapa', 'phone' => '9841234567', 'role' => 'teacher', 'password_setup' => 'invite'])
        ->assertSessionHasErrors(['phone' => 'SMS is not set up for this school, so a sign-in link cannot be sent to a phone. Add an email, set up SMS under SMS & Alerts, or type a temporary password instead.']);

    expect(User::where('phone', '9841234567')->exists())->toBeFalse();
});

it('lets the person set a password through the link, then sign in with it, once', function () {
    $user = teacher(['email' => 'gita@example.com']);
    $user->forceFill(['invited_at' => now()])->save();
    $link = invitationPath(app(AccountInvitations::class)->link($user));

    $this->get($link)->assertOk()->assertSee('Set your password')->assertSee('gita@example.com');
    $this->post($link, ['password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])
        ->assertRedirect('/admin/login');

    expect(Hash::check('NewPassword123', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->invited_at)->toBeNull();
    $this->get($link)->assertForbidden()->assertSee('This link no longer works');
    $this->post('/admin/login', ['email' => 'gita@example.com', 'password' => 'NewPassword123'])->assertRedirect('/admin');
});

it('ends the earlier link when a new one is sent', function () {
    Mail::fake();
    $user = teacher(['email' => 'gita@example.com']);
    $invitations = app(AccountInvitations::class);
    $invitations->send($user);
    $first = invitationPath($invitations->link($user));
    $this->travel(1)->minutes();

    $invitations->send($user->fresh());

    $this->get($first)->assertForbidden();
});

it('shows the expired page for a link that is too old or tampered with', function () {
    $user = teacher();
    $invitations = app(AccountInvitations::class);
    $user->forceFill(['invited_at' => now()])->save();
    $link = invitationPath($invitations->link($user));

    $this->get(str_replace('v=', 'v=x', $link))->assertForbidden()->assertSee('This link no longer works');
    $this->travel(AccountInvitations::VALID_DAYS + 1)->days();
    $this->get($link)->assertForbidden();
});

it('does not open another school\'s account through its link', function () {
    $other = $this->makeSchool('other');
    $link = app(CurrentSchool::class)->run($other, function () {
        $user = teacher();
        $user->forceFill(['invited_at' => now()])->save();

        return invitationPath(app(AccountInvitations::class)->link($user));
    });

    $this->get($link)->assertForbidden()->assertSee('This link no longer works');
});

it('shows the same expired page whether or not the account exists', function (string $link) {
    $this->get($link)->assertForbidden()->assertSee('This link no longer works');
    $this->post($link, ['password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])
        ->assertForbidden()->assertSee('This link no longer works');
})->with([
    'an account of this school' => fn () => '/admin/invitation/'.teacher()->id.'?v=guess',
    'an account that does not exist' => fn () => '/admin/invitation/999999?v=guess',
    'a deactivated account with a signed link' => function () {
        $user = teacher(['is_active' => false]);
        $user->forceFill(['invited_at' => now()])->save();

        return invitationPath(app(AccountInvitations::class)->link($user));
    },
]);

it('sends a fresh sign-in link from the user page', function () {
    Mail::fake();
    $teacher = teacher(['email' => 'gita@example.com']);

    $this->actingAs(schoolAdmin())->post("/admin/users/{$teacher->id}/invite")->assertSessionHas('success', 'A sign-in link was sent by email.');

    Mail::assertQueued(AccountInvitation::class, 1);
});

it('escapes the person\'s name in the invitation email', function () {
    $mail = new AccountInvitation('Test School', '<script>alert(1)</script>', 'gita@example.com', 'https://test.localhost/admin/invitation/1', 7);

    expect($mail->render())->toContain('&lt;script&gt;')->not->toContain('<script>alert(1)</script>');
});

it('sends the invitation in the language its recipient chose, also from the queue', function () {
    $teacher = teacher(['email' => 'gita@example.com', 'locale' => 'ne']);

    $this->actingAs(schoolAdmin())->post("/admin/users/{$teacher->id}/invite")->assertSessionHas('success', 'A sign-in link was sent by email.');

    expect(sentMailSubjects())->toBe(['Test School मा तपाईंको साइन इन']);
});

it('opens a link made on the subdomain after the redirect to the school\'s own domain, once', function () {
    $user = teacher(['email' => 'gita@example.com']);
    $user->forceFill(['invited_at' => now()])->save();
    $link = app(AccountInvitations::class)->link($user); // made on http://test.localhost
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'test-school.edu.np', 'verified_at' => now(), 'is_primary' => true]);
    $onPrimaryDomain = str_replace('//test.localhost/', '//test-school.edu.np/', $link);

    $this->get($link)->assertMovedPermanently()->assertRedirect($onPrimaryDomain);
    $this->get($onPrimaryDomain.'0')->assertForbidden()->assertSee('This link no longer works'); // edited signature
    $this->get($onPrimaryDomain)->assertOk()->assertSee('gita@example.com');
    $this->post($onPrimaryDomain, ['password' => 'MyOwnPass123', 'password_confirmation' => 'MyOwnPass123'])->assertRedirect();

    expect(Hash::check('MyOwnPass123', $user->fresh()->password))->toBeTrue();
    $this->get($onPrimaryDomain)->assertForbidden()->assertSee('This link no longer works');
});
