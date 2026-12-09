<?php

namespace App\Mail;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Job application → all admins + the madrasah's reps. Queued (ShouldQueue). */
class JobApplicationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public JobApplication $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('notifications.mail.job_application_subject', [
            'title' => $this->application->job?->title ?? '—',
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.job-application', with: [
            'application' => $this->application,
            'url' => route('admin.dashboard'),
        ]);
    }
}
