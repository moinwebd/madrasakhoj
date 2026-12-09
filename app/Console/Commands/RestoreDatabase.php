<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

/**
 * Database restore (Phase 3): php artisan madrasakhoj:restore {file}
 * {file} is a file name inside storage/app/private/backups/ (or a full
 * path). WARNING: this replaces the current database — confirm first.
 */
class RestoreDatabase extends Command
{
    protected $signature = 'madrasakhoj:restore {file : Backup file name (in storage/app/private/backups) or full path} {--force : Skip the confirmation prompt}';

    protected $description = 'Restore the database from a backup file (destructive — confirms first)';

    public function handle(): int
    {
        $given = (string) $this->argument('file');
        $path = is_file($given) ? $given : Backup::resolvePath($given);

        if ($path === null) {
            $this->error('ব্যাকআপ ফাইলটি পাওয়া যায়নি: '.$given);
            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('বর্তমান ডাটাবেস মুছে ফেলা হবে এবং "'.$path.'" থেকে রিস্টোর করা হবে। আপনি কি নিশ্চিত?')) {
            $this->info('বাতিল করা হয়েছে।');
            return self::SUCCESS;
        }

        try {
            Backup::restore($path);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info('রিস্টোর সম্পূর্ণ হয়েছে।');

        return self::SUCCESS;
    }
}
