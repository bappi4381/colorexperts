<?php

namespace App\Mail;

use App\Models\QuoteRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class QuoteRequestAutoReply extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public QuoteRequest $quoteRequest)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'We received your quote request',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.quote-request-auto-reply',
        );
    }
}
