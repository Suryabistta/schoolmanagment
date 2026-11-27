<?php

namespace App\Mail;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * To the person who asked for a whole-school data export (App\Services\Privacy\SchoolDataExporter), once it is
 * ready. The link opens the page where they download it after signing in; the archive itself is never attached.
 * Sent by the export job, so it is not queued again. Plain values only.
 */
class DataExportReady extends Mailable
{
    use Queueable;

    public function __construct(
        public string $schoolName,
        public string $personName,
        public string $link,
        public CarbonInterface $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your data export for :school is ready', ['school' => $this->schoolName]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.data-export-ready');
    }
}
