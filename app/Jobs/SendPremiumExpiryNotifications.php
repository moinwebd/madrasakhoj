<?php

namespace App\Jobs;

use App\Models\PremiumRequest;
use App\Support\Notify;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Premium expiry warnings, in the background.
 *
 * Dispatched by madrasakhoj:premium-expiring (daily scheduler).
 * Notifies the admins + the madrasah's reps (in-app) and queues
 * an expiry-warning email to the reps for every active premium
 * expiring within $days days.
 *
 * Idempotent: a premium is warned only while expiry_warned_at is
 * null, and the stamp is set in the same step — a daily re-run
 * (or a manual re-run of the command) never sends duplicates.
 * Tries 3, backoff 10s/60s.
 */
class SendPremiumExpiryNotifications implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function backoff(): array
    {
        return [10, 60];
    }

    public function __construct(public int $days = 7) {}

    public function handle(): void
    {
        $expiring = PremiumRequest::active()
            ->with(['madrasah', 'plan'])
            ->whereNull('expiry_warned_at')
            ->where('expires_at', '<=', now()->addDays(max(1, $this->days)))
            ->orderBy('expires_at')
            ->get();

        foreach ($expiring as $premiumRequest) {
            Notify::premiumExpiring($premiumRequest);

            // Stamp after a successful notify, so a failed notify
            // is retried (and can still warn) while a successful
            // one is never warned twice.
            $premiumRequest->update(['expiry_warned_at' => now()]);
        }
    }
}
