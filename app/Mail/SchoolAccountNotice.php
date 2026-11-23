<?php

namespace App\Mail;

use App\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Platform → school: trial ending soon, or account suspended. */
class SchoolAccountNotice extends Mailable
{
    use Queueable, SerializesModels;

    /** @param  'trial_ending'|'suspended'  $kind */
    public function __construct(public School $school, public string $kind, public int $daysLeft = 0) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: match ($this->kind) {
            'trial_ending' => $this->daysLeft <= 1 ? "Your trial ends tomorrow – {$this->school->name}" : "Your trial ends in {$this->daysLeft} days – {$this->school->name}",
            default => "Your school website is paused – {$this->school->name}",
        });
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.school-account-notice');
    }
}
