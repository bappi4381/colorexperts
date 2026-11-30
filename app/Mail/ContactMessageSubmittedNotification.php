<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessageSubmittedNotification extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public ContactMessage $contactMessage)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        $type = $this->contactMessage->type->getLabel();
        $division = $this->contactMessage->division?->name ?? 'Color Experts';

        return new Envelope(
            subject: "{$type} — {$division}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.contact-message-submitted',
        );
    }
}
