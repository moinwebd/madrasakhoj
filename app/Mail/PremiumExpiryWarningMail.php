<?php

namespace App\Mail;

use App\Models\PremiumRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Premium expiry warning (7 days out) → the madrasah's reps. Queued (ShouldQueue). */
class PremiumExpiryWarningMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public PremiumRequest $premiumRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('notifications.mail.premium_expiry_subject', [
            'name' => $this->premiumRequest->madrasah?->displayName() ?? '—',
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.premium-expiry-warning', with: [
            'premiumRequest' => $this->premiumRequest,
            'url' => $this->premiumRequest->madrasah
                ? route('rep.premium-requests.create', $this->premiumRequest->madrasah)
                : route('rep.dashboard'),
        ]);
    }
}
