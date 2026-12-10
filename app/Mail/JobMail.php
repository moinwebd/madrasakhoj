<?php

namespace App\Mail;

use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** New job filed by a representative → all admins. Queued (ShouldQueue). */
class JobMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Job $job) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('notifications.mail.job_created_subject', [
            'title' => $this->job->title,
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.job-created', with: [
            'job' => $this->job,
            'url' => route('admin.dashboard'),
        ]);
    }
}
