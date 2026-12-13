<?php

namespace App\Jobs;

use App\Models\LinkCheck;
use App\Models\Madrasah;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Broken-link checking, in the background (Phase 3 monitoring).
 *
 * HEAD-checks every madrasah website with short timeouts and
 * records the result in link_checks. A HEAD 4xx is retried once
 * with a lightweight GET before the link is marked broken (some
 * servers reject HEAD while serving GET fine). Dispatched by the
 * madrasakhoj:check-links command (and the weekly scheduler) —
 * the command returns immediately and the worker does the slow
 * HTTP calls. Idempotent: each run upserts one LinkCheck row per
 * madrasah, so a retry just re-checks and overwrites. Tries 3,
 * backoff 30s/120s (a transient network blip should not fail
 * the whole batch).
 */
class CheckLinksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function backoff(): array
    {
        return [30, 120];
    }

    public function __construct(public int $limit = 100) {}

    public function handle(): void
    {
        // Rotate: madrasahs never checked (or checked longest ago)
        // go first, so the batch does not keep re-checking the same
        // first 100 rows while the rest are never looked at.
        $madrasahs = Madrasah::whereNotNull('website')
            ->where('website', '!=', '')
            ->leftJoin('link_checks', 'madrasahs.id', '=', 'link_checks.madrasah_id')
            ->select('madrasahs.*')
            // MySQL has no NULLS FIRST syntax (production failed
            // 13 Dec 2026); "IS NOT NULL" sorts never-checked
            // rows (0) before checked rows (1) on MySQL + SQLite.
            ->orderByRaw('link_checks.checked_at IS NOT NULL ASC, link_checks.checked_at ASC, madrasahs.id ASC')
            ->limit(max(1, $this->limit))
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
                if ($httpStatus < 400) {
                    $status = 'ok';
                } else {
                    // Some servers reject HEAD (405) or block it
                    // while serving GET fine — retry once with a
                    // lightweight GET before calling the link broken.
                    $get = Http::timeout(5)->connectTimeout(5)->get($url);
                    $httpStatus = $get->status();
                    $status = $httpStatus < 400 ? 'ok' : 'broken';
                }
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
        }

        Log::info('madrasakhoj:check-links done', $counts);
    }
}
