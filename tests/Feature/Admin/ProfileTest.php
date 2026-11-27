<?php

use App\Mail\SignInEmailChanged;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

it('changes the email with the current password and tells the old address', function () {
    Mail::fake();
    $editor = editor(['email' => 'old@example.com']);

    $this->actingAs($editor)
        ->put('/admin/profile', ['name' => $editor->name, 'email' => 'new@example.com', 'current_password_for_email' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect($editor->fresh()->email)->toBe('new@example.com');
    Mail::assertQueued(SignInEmailChanged::class, fn (SignInEmailChanged $mail) => $mail->hasTo('old@example.com')
        && ! $mail->hasTo('new@example.com')
        && $mail->personName === $editor->name);
});

it('sends the email-changed notice in the person\'s own language when the worker sends it', function () {
    Queue::fake([SendQueuedMailable::class]);
    $editor = editor(['email' => 'old@example.com', 'locale' => 'ne']);

    $this->actingAs($editor)
        ->put('/admin/profile', ['name' => $editor->name, 'email' => 'new@example.com', 'current_password_for_email' => 'password'])
        ->assertSessionHasNoErrors();

    // As a worker: through the queue's serialisation, outside the request (so in the app's default language).
    $job = unserialize(serialize(Queue::pushed(SendQueuedMailable::class)->sole()));
    app()->setLocale('en');
    $job->handle(app(MailFactory::class));

    expect(sentMailSubjects())->toBe(['Test School मा साइन इन गर्ने तपाईंको इमेल परिवर्तन गरियो']);
});

it('refuses to change the email without the right current password', function (?string $password, string $message) {
    Mail::fake();
    $editor = editor(['email' => 'old@example.com']);

    $this->actingAs($editor)
        ->put('/admin/profile', ['name' => 'Renamed', 'email' => 'attacker@example.com', 'current_password_for_email' => $password])
        ->assertSessionHasErrors(['current_password_for_email' => $message]);

    expect($editor->fresh())->email->toBe('old@example.com')->name->not->toBe('Renamed');
    Mail::assertNothingQueued();
})->with([
    'no password' => [null, 'Type your current password to change your email.'],
    'a wrong password' => ['wrong-password', 'That is not your current password.'],
]);

it('saves the name without the password when the email stays the same', function () {
    Mail::fake();
    $editor = editor(['email' => 'same@example.com']);

    $this->actingAs($editor)
        ->put('/admin/profile', ['name' => 'Renamed', 'email' => 'same@example.com'])
        ->assertSessionHasNoErrors();

    expect($editor->fresh()->name)->toBe('Renamed');
    Mail::assertNothingQueued();
});

it('asks for the password when a phone-only account adds an email, and has no old address to tell', function () {
    Mail::fake();
    $teacher = teacher(['email' => null, 'phone' => '9841234567']);
    $this->actingAs($teacher)->put('/admin/profile', ['name' => $teacher->name, 'email' => 'first@example.com'])
        ->assertSessionHasErrors('current_password_for_email');

    $this->put('/admin/profile', ['name' => $teacher->name, 'email' => 'first@example.com', 'current_password_for_email' => 'password'])
        ->assertSessionHasNoErrors();

    expect($teacher->fresh()->email)->toBe('first@example.com');
    Mail::assertNothingQueued();
});

it('does not say which account elsewhere uses an email', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => teacher(['email' => 'theirs@example.com']));
    $editor = editor(['email' => 'old@example.com']);

    $this->actingAs($editor)
        ->put('/admin/profile', ['name' => $editor->name, 'email' => 'theirs@example.com', 'current_password_for_email' => 'password'])
        ->assertSessionHasErrors(['email' => 'This email can\'t be used. Use another address or ask platform support.']);

    expect($editor->fresh()->email)->toBe('old@example.com');
});

it('escapes the person\'s name and the school name in the email-changed notice', function () {
    $mail = new SignInEmailChanged('<b>Test School</b>', '<script>alert(1)</script>');

    expect($mail->render())
        ->toContain('&lt;script&gt;')->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;b&gt;Test School')->not->toContain('<b>Test School</b>');
});
