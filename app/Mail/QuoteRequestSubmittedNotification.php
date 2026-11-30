<?php

namespace App\Mail;

use App\Models\QuoteRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class QuoteRequestSubmittedNotification extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public QuoteRequest $quoteRequest)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        $division = $this->quoteRequest->division?->name ?? 'Color Experts';

        return new Envelope(
            subject: "New quote request — {$division}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.quote-request-submitted',
        );
    }
}
