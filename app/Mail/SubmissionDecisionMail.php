<?php

namespace App\Mail;

use App\Models\Madrasah;
use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Submission decision (approved/rejected) → the person who filed
 * it: a representative registration, a public /joma submission,
 * or a profile claim. Queued (ShouldQueue).
 */
class SubmissionDecisionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Submission $submission,
        public ?Madrasah $madrasah = null,
    ) {}

    protected function name(): string
    {
        return $this->madrasah?->displayName()
            ?? $this->submission->madrasah?->displayName()
            ?? $this->submission->name_bn
            ?? $this->submission->name
            ?? '—';
    }

    protected function key(string $part): string
    {
        $status = $this->submission->status === 'approved' ? 'approved' : 'rejected';
        $kind = $this->submission->kind === 'claim' ? 'claim' : 'new';

        return "notifications.mail.submission_decided_{$part}_{$status}_{$kind}";
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __($this->key('subject'), [
            'name' => $this->name(),
        ]));
    }

    public function content(): Content
    {
        $approved = $this->submission->status === 'approved';
        $claim = $this->submission->kind === 'claim';
        // A guest claim approval links nobody — the claimant must
        // register first, so the mail says so and links there.
        $needsRegistration = $approved && $claim && ! $this->submission->user_id;

        $url = match (true) {
            $needsRegistration => $this->submission->claimAcceptUrl() ?? route('rep.register'),
            $approved && $this->submission->user_id && $this->madrasah => route('rep.dashboard'),
            $approved && $this->madrasah?->verified => route('madrasahs.show', $this->madrasah->slug),
            default => route('home'),
        };

        return new Content(view: 'emails.submission-decision', with: [
            'submission' => $this->submission,
            'name' => $this->name(),
            'lineKey' => $needsRegistration
                ? 'notifications.mail.submission_decided_line_approved_claim_register'
                : $this->key('line'),
            'url' => $url,
        ]);
    }
}
