<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Contact form message → support@madrasakhoj.com (queued). */
class ContactMessageMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $subjectText,
        public string $messageText,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'MadrasaKhoj contact: '.$this->subjectText);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-message');
    }
}
