<?php

namespace App\Support;

/**
 * Crude bot filter for analytics (Phase 2). Profile views and
 * contact clicks from known crawlers are not counted. This is a
 * substring check on the User-Agent only — it keeps the obvious
 * bots out without any extra dependency or tracking.
 */
class BotCheck
{
    protected const BOT_MARKERS = [
        'bot', 'crawl', 'spider', 'slurp', 'facebookexternalhit',
        'twitterbot', 'linkedinbot', 'googlebot', 'bingbot', 'yandex',
        'baiduspider', 'duckduckbot', 'ahrefs', 'semrush', 'mj12bot',
        'petalbot', 'headless', 'phantomjs', 'curl', 'wget', 'python-',
    ];

    public static function isBot(?string $userAgent): bool
    {
        if ($userAgent === null || $userAgent === '') {
            return true;
        }

        $ua = mb_strtolower($userAgent);

        foreach (self::BOT_MARKERS as $marker) {
            if (str_contains($ua, $marker)) {
                return true;
            }
        }

        return false;
    }
}
