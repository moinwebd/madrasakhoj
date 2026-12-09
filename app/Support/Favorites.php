<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Guest favorites (bookmarks) — no user accounts needed (only admin
 * accounts exist, public registration is disabled). Favorite
 * madrasah IDs live in an encrypted, HttpOnly cookie on the
 * visitor's own browser. No personal data is stored anywhere:
 * just a list of madrasah IDs, capped at 100.
 */
class Favorites
{
    public const COOKIE = 'madrasakhoj_favorites';

    public const MAX = 100;

    /** Favorite madrasah IDs from the visitor's cookie (sanitized). */
    public static function ids(Request $request): array
    {
        $raw = $request->cookie(self::COOKIE);

        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return [];
        }

        $ids = [];
        foreach ($decoded as $id) {
            if (is_int($id) && $id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique(array_slice($ids, 0, self::MAX)));
    }

    public static function has(Request $request, int $id): bool
    {
        return in_array($id, self::ids($request), true);
    }

    /** Toggle one ID and return the new list. */
    public static function toggle(Request $request, int $id): array
    {
        $ids = self::ids($request);

        if (in_array($id, $ids, true)) {
            $ids = array_values(array_diff($ids, [$id]));
        } else {
            $ids[] = $id;
            $ids = array_values(array_unique(array_slice($ids, 0, self::MAX)));
        }

        return $ids;
    }

    /**
     * One-year cookie carrying the favorite IDs (JSON, encrypted by Laravel).
     * NOTE: Symfony's Cookie::create() takes a Unix timestamp for the
     * expiry — NOT minutes (Laravel's cookie() helper takes minutes).
     * Passing minutes here would expire the cookie in January 1970.
     */
    public static function cookie(array $ids): Cookie
    {
        return Cookie::create(
            self::COOKIE,
            json_encode(array_values($ids)),
            time() + 60 * 60 * 24 * 365,
        );
    }
}
