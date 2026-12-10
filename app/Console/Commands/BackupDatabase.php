<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

/**
 * Database backup (Phase 3): php artisan madrasakhoj:backup
 * Writes a timestamped .sql file to storage/app/private/backups/.
 */
class BackupDatabase extends Command
{
    protected $signature = 'madrasakhoj:backup';

    protected $description = 'Dump the database to a timestamped SQL file in storage/app/private/backups';

    public function handle(): int
    {
        try {
            $path = Backup::create();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info('ব্যাকআপ তৈরি হয়েছে: '.$path.' ('.number_format(filesize($path)).' বাইট)');

        return self::SUCCESS;
    }
}
