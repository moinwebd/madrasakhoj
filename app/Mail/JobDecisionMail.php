<?php

namespace App\Mail;

use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Job decision (approved/rejected) → the madrasah's reps. Queued (ShouldQueue). */
class JobDecisionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Job $job) {}

    public function envelope(): Envelope
    {
        $key = $this->job->status === 'approved'
            ? 'notifications.mail.job_decided_subject_approved'
            : 'notifications.mail.job_decided_subject_rejected';

        return new Envelope(subject: __($key, [
            'title' => $this->job->title,
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.job-decision', with: [
            'job' => $this->job,
            'url' => $this->job->status === 'approved'
                ? route('jobs.show', $this->job->id)
                : route('rep.dashboard', ['madrasah' => $this->job->madrasah_id]),
        ]);
    }
}
