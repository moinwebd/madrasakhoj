<?php

namespace App\Mail;

use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * New madrasah submission → all admins. Queued (ShouldQueue), so
 * the public form never waits on mail — the queue worker sends it.
 * Live mail needs MAIL_* env values from the chosen external
 * provider (Brevo/Resend) at deploy time; nothing is hardcoded.
 */
class NewSubmissionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Submission $submission) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('notifications.mail.submission_subject', [
            'name' => $this->submission->name_bn ?? $this->submission->name,
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-submission', with: [
            'submission' => $this->submission,
            'url' => route('admin.dashboard'),
        ]);
    }
}
