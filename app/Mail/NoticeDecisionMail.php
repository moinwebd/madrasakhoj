<?php

namespace App\Mail;

use App\Models\Notice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Notice decision (published/rejected) → the madrasah's reps. Queued (ShouldQueue). */
class NoticeDecisionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Notice $notice) {}

    public function envelope(): Envelope
    {
        $key = $this->notice->status === 'published'
            ? 'notifications.mail.notice_decided_subject_approved'
            : 'notifications.mail.notice_decided_subject_rejected';

        return new Envelope(subject: __($key, [
            'title' => $this->notice->title,
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notice-decision', with: [
            'notice' => $this->notice,
            'url' => $this->notice->status === 'published'
                ? route('notices.index')
                : ($this->notice->madrasah
                    ? route('rep.notices.show', [$this->notice->madrasah, $this->notice])
                    : route('notices.index')),
        ]);
    }
}
