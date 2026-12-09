<?php

namespace App\Mail;

use App\Models\MadrasahUpdateRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Update-request decision (approved/rejected) → the rep who filed it. Queued (ShouldQueue). */
class UpdateRequestDecisionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public MadrasahUpdateRequest $updateRequest) {}

    public function envelope(): Envelope
    {
        $key = $this->updateRequest->status === 'approved'
            ? 'notifications.mail.update_request_decided_subject_approved'
            : 'notifications.mail.update_request_decided_subject_rejected';

        return new Envelope(subject: __($key, [
            'name' => $this->updateRequest->madrasah?->displayName() ?? '—',
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.update-request-decision', with: [
            'updateRequest' => $this->updateRequest,
            'url' => $this->updateRequest->madrasah
                ? route('rep.update-requests.create', $this->updateRequest->madrasah)
                : route('rep.dashboard'),
        ]);
    }
}
