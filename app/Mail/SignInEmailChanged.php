<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * To the old address when someone changes their own sign-in email under My account, so a person whose
 * session was taken over hears that sign-in and reset emails now go elsewhere. The new address is left
 * out: the old mailbox may no longer be theirs. Plain values only, so the queue worker can send it
 * without knowing the school.
 */
class SignInEmailChanged extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $schoolName, public string $personName)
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
