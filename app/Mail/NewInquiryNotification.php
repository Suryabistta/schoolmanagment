<?php

namespace App\Mail;

use App\Models\AdmissionInquiry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** To the school: a new admission inquiry or contact message arrived. */
class NewInquiryNotification extends Mailable
{
    public function __construct(public Model $inquiry, public array $site) {}

    public function envelope(): Envelope
    {
        $isAdmission = $this->inquiry instanceof AdmissionInquiry;

        return new Envelope(
            subject: $isAdmission
                ? __('New admission inquiry (:reference)', ['reference' => $this->inquiry->reference])
                : __('New message: :subject (:reference)', ['subject' => $this->inquiry->subject, 'reference' => $this->inquiry->reference]),
            replyTo: $this->inquiry->email ? [new Address($this->inquiry->email, $isAdmission ? $this->inquiry->guardian_name : $this->inquiry->name)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-inquiry', with: [
            'isAdmission' => $this->inquiry instanceof AdmissionInquiry,
            'adminUrl' => $this->inquiry instanceof AdmissionInquiry
                ? route('admin.admission-inquiries.show', $this->inquiry)
                : route('admin.contact-inquiries.show', $this->inquiry),
        ]);
    }
}
