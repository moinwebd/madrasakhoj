<?php

namespace App\Console\Commands;

use App\Models\LinkCheck;
use App\Models\Madrasah;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Broken-link monitoring (Phase 3): HEAD-check every madrasah website
 * with short timeouts and record the result. Command only — never run
 * on web requests. Run: php artisan madrasakhoj:check-links
 */
class CheckLinks extends Command
{
    protected $signature = 'madrasakhoj:check-links {--limit=100 : Maximum number of madrasahs to check}';

    protected $description = 'Check madrasah website links and record broken/unreachable ones';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));

        $madrasahs = Madrasah::whereNotNull('website')
            ->where('website', '!=', '')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $counts = ['ok' => 0, 'broken' => 0, 'unreachable' => 0];

        foreach ($madrasahs as $madrasah) {
            $url = $madrasah->website;
            if (! preg_match('#^https?://#i', $url)) {
                $url = 'https://'.$url;
            }

            $status = 'unreachable';
            $httpStatus = null;
            $error = null;

            try {
                $response = Http::timeout(5)->connectTimeout(5)->head($url);
                $httpStatus = $response->status();
                $status = $httpStatus < 400 ? 'ok' : 'broken';
            } catch (ConnectionException $e) {
                $error = 'সংযোগ করা যায়নি (সময় শেষ বা হোস্ট পাওয়া যায়নি)।';
            } catch (\Throwable $e) {
                $error = mb_substr($e->getMessage(), 0, 200);
            }

            LinkCheck::updateOrCreate(
                ['madrasah_id' => $madrasah->id],
                [
                    'url' => $url,
                    'status' => $status,
                    'http_status' => $httpStatus,
                    'error' => $error,
                    'checked_at' => now(),
                ]
            );

            $counts[$status]++;
            $this->line("{$madrasah->slug}: {$status}".($httpStatus ? " ({$httpStatus})" : ''));
        }

        $this->info("শেষ: ঠিক আছে {$counts['ok']}টি, ভাঙা {$counts['broken']}টি, খোলা যাচ্ছে না {$counts['unreachable']}টি।");

        return self::SUCCESS;
    }
}
