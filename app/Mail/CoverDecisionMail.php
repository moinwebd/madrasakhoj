<?php

namespace App\Mail;

use App\Models\CoverRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Cover/logo request decision (approved/rejected) → the filing rep. Queued. */
class CoverDecisionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public CoverRequest $coverRequest) {}

    protected function key(string $part): string
    {
        $status = $this->coverRequest->status === 'approved' ? 'approved' : 'rejected';
        $kind = $this->coverRequest->kind === 'logo' ? 'logo' : 'cover';

        return "notifications.mail.cover_decided_{$part}_{$status}_{$kind}";
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __($this->key('subject'), [
            'name' => $this->coverRequest->madrasah?->displayName() ?? '—',
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.cover-decision', with: [
            'coverRequest' => $this->coverRequest,
            'lineKey' => $this->key('line'),
            'url' => route('rep.dashboard'),
        ]);
    }
}
