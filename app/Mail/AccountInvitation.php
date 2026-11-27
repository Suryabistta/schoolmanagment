<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * School → new staff account: "set your password" link (App\Services\AccountInvitations).
 * Plain values only, so the queue worker can send it without knowing the school. Encrypted in the queue:
 * the link sets the account's password.
 */
class AccountInvitation extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $schoolName,
        public string $personName,
        public string $signInName,
        public string $link,
        public int $validDays,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your sign-in for :school', ['school' => $this->schoolName]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.account-invitation');
    }
}
