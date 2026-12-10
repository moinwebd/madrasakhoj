<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Delete abandoned CSV import previews (storage/app/private/imports/).
 * A preview file is only deleted by ImportController::confirm() —
 * if the admin never confirms, the file would sit there forever.
 * Anything older than 24 hours is safe to remove: a preview that
 * old is no longer being confirmed.
 * Run: php artisan madrasakhoj:cleanup-imports (daily via scheduler)
 */
class CleanupImports extends Command
{
    protected $signature = 'madrasakhoj:cleanup-imports {--hours=24 : Delete preview files older than this many hours}';

    protected $description = 'Delete abandoned CSV import preview files older than 24 hours';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $cutoff = now()->subHours($hours)->timestamp;
        $disk = Storage::disk('local');

        $deleted = 0;
        foreach ($disk->files('imports') as $file) {
            if (! str_ends_with($file, '.csv')) {
                continue;
            }
            $modified = $disk->lastModified($file);
            if ($modified !== false && $modified < $cutoff) {
                $disk->delete($file);
                $deleted++;
            }
        }

        $this->info("Deleted {$deleted} abandoned import preview file(s) older than {$hours} hour(s).");

        return self::SUCCESS;
    }
}
