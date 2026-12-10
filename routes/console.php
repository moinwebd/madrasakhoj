<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduler — runs via the VPS cron (php artisan schedule:run
// every minute; see docs/VPS-DEPLOY.md). The premium-expiring
// command marks past-due premiums 'expired' and queues expiry
// warnings (once per premium — see SendPremiumExpiryNotifications).
// The broken-link check runs weekly; it is queue-dispatched, so
// the scheduler never waits on HTTP calls.
Schedule::command('madrasakhoj:premium-expiring')->dailyAt('08:00');
Schedule::command('madrasakhoj:check-links')->sundays()->at('03:00');
Schedule::command('madrasakhoj:cleanup-imports')->dailyAt('04:00');
