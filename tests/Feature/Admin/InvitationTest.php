<?php

use App\Jobs\SendQueuedSms;
use App\Mail\AccountInvitation;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\AccountInvitations;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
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

it('texts the link to a teacher who has only a mobile number', function () {
    Queue::fake([SendQueuedSms::class]);

    $this->actingAs(schoolAdmin())->post('/admin/users', ['name' => 'Hari Thapa', 'phone' => '+977 984-1234567', 'role' => 'teacher', 'password_setup' => 'invite'])
        ->assertSessionHas('success', 'Account created for Hari Thapa. A sign-in link was sent by SMS.');

    $user = User::firstWhere('phone', '9841234567');
    $sms = SmsLog::where('purpose', 'account_invitation')->sole();
    expect($user->email)->toBeNull()
        ->and($sms->recipient_phone)->toBe('9841234567')
        ->and($sms->status)->toBe('queued')
        ->and($sms->message)->toContain('/admin/invitation/'.$user->id);
    Queue::assertPushed(SendQueuedSms::class, fn (SendQueuedSms $job) => $job->smsLogIds === [$sms->id]);
});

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

    $this->get($link)->assertNotFound();
});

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
