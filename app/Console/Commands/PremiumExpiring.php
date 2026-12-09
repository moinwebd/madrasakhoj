<?php

namespace App\Console\Commands;

use App\Jobs\SendPremiumExpiryNotifications;
use App\Models\PremiumRequest;
use Illuminate\Console\Command;

/**
 * Premium expiry housekeeping. Display expiry is time-based
 * (PremiumRequest::scopeActive), so nothing breaks if this command
 * never runs — but it marks past-due approvals 'expired' for the
 * admin lists, shows the ones expiring soon so the admin can
 * follow up for renewal, and queues expiry-warning notifications
 * (in-app for admins + reps, email for reps) via a job.
 * Run: php artisan madrasakhoj:premium-expiring
 */
class PremiumExpiring extends Command
{
    protected $signature = 'madrasakhoj:premium-expiring {--days=7 : Warn about premiums expiring within this many days}';

    protected $description = 'Mark expired premium listings and list the ones expiring soon';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));

        $expired = PremiumRequest::where('status', 'approved')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $this->info("Marked {$expired} premium listing(s) as expired.");

        $expiring = PremiumRequest::active()
            ->with(['madrasah', 'plan'])
            ->where('expires_at', '<=', now()->addDays($days))
            ->orderBy('expires_at')
            ->get();

        if ($expiring->isEmpty()) {
            $this->info("No premium listing expires within {$days} days.");
        } else {
            $this->table(
                ['Madrasah', 'Plan', 'Expires', 'Price (BDT)'],
                $expiring->map(fn (PremiumRequest $r) => [
                    $r->madrasah?->displayName() ?? '—',
                    $r->plan?->name ?? '—',
                    $r->expires_at?->format('d/m/Y'),
                    $r->price_bdt,
                ])->all()
            );
        }

        // Expiry warnings (in-app for admins + reps, email for
        // reps) go through a queued job — the command itself only
        // reports, it never waits on mail. The job warns each
        // premium once (expiry_warned_at), so re-runs are safe.
        SendPremiumExpiryNotifications::dispatch($days);
        $this->info('Expiry-warning notifications queued.');

        return self::SUCCESS;
    }
}
