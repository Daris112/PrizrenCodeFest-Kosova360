<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReportResponseEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $reportUrl,
        public readonly string $language,
    ) {
        $this->locale($language);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: trans('report_response_email.subject', [], $this->language),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.report-response',
            text: 'emails.report-response-text',
            with: ['reportUrl' => $this->reportUrl, 'language' => $this->language],
        );
    }
}
