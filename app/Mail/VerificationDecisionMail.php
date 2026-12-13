<?php

namespace App\Mail;

use App\Models\VerificationRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Verification decision (approved/rejected) → the requesting rep. Queued. */
class VerificationDecisionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public VerificationRequest $verificationRequest) {}

    public function envelope(): Envelope
    {
        $key = $this->verificationRequest->status === 'approved'
            ? 'notifications.mail.verification_decided_subject_approved'
            : 'notifications.mail.verification_decided_subject_rejected';

        return new Envelope(subject: __($key, [
            'name' => $this->verificationRequest->madrasah?->displayName() ?? '—',
        ]));
    }

    public function content(): Content
    {
        $madrasah = $this->verificationRequest->madrasah;

        return new Content(view: 'emails.verification-decision', with: [
            'verificationRequest' => $this->verificationRequest,
            'url' => $madrasah ? route('rep.dashboard') : route('home'),
        ]);
    }
}
