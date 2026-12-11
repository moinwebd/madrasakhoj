<?php

namespace App\Mail;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** New chat message → the other side (admins, or the madrasah's reps). Queued (ShouldQueue). */
class ChatMessageMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Message $message) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('notifications.mail.chat_message_subject', [
            'name' => $this->message->madrasah?->displayName() ?? '—',
        ]));
    }

    public function content(): Content
    {
        // The mail only ever goes to the OTHER side: an admin's
        // reply goes to the reps (rep thread), a rep's message
        // goes to the admins (admin inbox thread).
        $url = $this->message->isFromAdmin()
            ? route('rep.chat.show', $this->message->madrasah_id)
            : route('admin.chat.show', $this->message->madrasah_id);

        return new Content(view: 'emails.chat-message', with: [
            // Named chatMessage, not message: Laravel reserves
            // $message in mail views for its own message object.
            'chatMessage' => $this->message,
            'url' => $url,
        ]);
    }
}
