<?php

namespace App\Console\Commands;

use App\Jobs\CheckLinksJob;
use Illuminate\Console\Command;

/**
 * Broken-link monitoring (Phase 3). Dispatches the check to the
 * queue — the HTTP HEAD calls are slow, so the command returns
 * immediately and the worker does the work (see CheckLinksJob).
 * Results land in link_checks, shown in the admin panel (link checks).
 * Run: php artisan madrasakhoj:check-links
 */
class CheckLinks extends Command
{
    protected $signature = 'madrasakhoj:check-links {--limit=100 : Maximum number of madrasahs to check}';

    protected $description = 'Queue a broken-link check for madrasah websites';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));

        CheckLinksJob::dispatch($limit);

        $this->info("Broken-link check queued ({$limit} madrasahs max) — the queue worker runs it in the background.");

        return self::SUCCESS;
    }
}
