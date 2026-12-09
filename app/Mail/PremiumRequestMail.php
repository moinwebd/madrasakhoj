<?php

namespace App\Mail;

use App\Models\PremiumRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Premium request → all admins. Queued (ShouldQueue). */
class PremiumRequestMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public PremiumRequest $premiumRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('notifications.mail.premium_request_subject', [
            'name' => $this->premiumRequest->madrasah?->displayName() ?? '—',
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.premium-request', with: [
            'premiumRequest' => $this->premiumRequest,
            'url' => route('admin.premium-requests.index'),
        ]);
    }
}
