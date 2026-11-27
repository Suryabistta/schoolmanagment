<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * To the old address when a sign-in email is changed, by its owner under My account or by a school admin
 * under Users ($changedByAdmin), so a person whose session was taken over, or whose admin was misled,
 * hears that sign-in and reset emails now go elsewhere. The new address is left out: the old mailbox may
 * no longer be theirs. Plain values only, so the queue worker can send it without knowing the school;
 * the sender sets the person's language with locale(), as the old address is no longer their account's.
 */
class SignInEmailChanged extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $schoolName, public string $personName, public bool $changedByAdmin = false)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your sign-in email for :school was changed', ['school' => $this->schoolName]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.sign-in-email-changed');
    }
}
