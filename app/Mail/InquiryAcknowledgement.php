<?php

namespace App\Mail;

use App\Models\AdmissionInquiry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** To the parent/visitor: "we received your inquiry", with the reference number. */
class InquiryAcknowledgement extends Mailable
{
    public function __construct(public Model $inquiry, public array $site) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), $this->site['school_name']),
            replyTo: $this->site['email'] ? [new Address($this->site['email'], $this->site['school_name'])] : [],
            subject: $this->inquiry instanceof AdmissionInquiry
                ? __('We received your admission inquiry (:reference)', ['reference' => $this->inquiry->reference])
                : __('We received your message (:reference)', ['reference' => $this->inquiry->reference]),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.inquiry-acknowledgement', with: ['isAdmission' => $this->inquiry instanceof AdmissionInquiry]);
    }
}
