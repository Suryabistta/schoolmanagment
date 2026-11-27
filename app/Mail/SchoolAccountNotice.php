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
            'trial_ending' => $this->daysLeft <= 1
                ? __('Your trial ends tomorrow – :school', ['school' => $this->school->name])
                : __('Your trial ends in :days days – :school', ['days' => $this->daysLeft, 'school' => $this->school->name]),
            default => __('Your school website is paused – :school', ['school' => $this->school->name]),
        });
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.school-account-notice');
    }
}
