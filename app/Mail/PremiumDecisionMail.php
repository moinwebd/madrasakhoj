<?php

namespace App\Mail;

use App\Models\PremiumRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Premium decision (approved/rejected) → the user who requested it. Queued (ShouldQueue). */
class PremiumDecisionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public PremiumRequest $premiumRequest) {}

    public function envelope(): Envelope
    {
        $key = $this->premiumRequest->status === 'approved'
            ? 'notifications.mail.premium_decided_subject_approved'
            : 'notifications.mail.premium_decided_subject_rejected';

        return new Envelope(subject: __($key, [
            'name' => $this->premiumRequest->madrasah?->displayName() ?? '—',
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.premium-decision', with: [
            'premiumRequest' => $this->premiumRequest,
            'url' => $this->premiumRequest->madrasah
                ? route('rep.premium-requests.create', $this->premiumRequest->madrasah)
                : route('rep.dashboard'),
        ]);
    }
}
