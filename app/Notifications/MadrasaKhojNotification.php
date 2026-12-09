<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * The single in-app notification for MadrasaKhoj (database
 * channel only — email goes through queued Mailables instead, so
 * the two channels stay independent).
 *
 * data: kind (e.g. submission.new), title, body, url (click-through
 * to the related admin/rep page, or null), madrasah_id (or null).
 * Title/body are resolved to plain strings at creation time, in
 * the locale active then (Bengali by default).
 */
class MadrasaKhojNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $kind,
        public string $title,
        public string $body,
        public ?string $url = null,
        public ?int $madrasahId = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'madrasah_id' => $this->madrasahId,
        ];
    }
}
