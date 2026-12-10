<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline security headers on every web response.
 *
 * - X-Frame-Options: DENY — the site cannot be framed (clickjacking).
 * - X-Content-Type-Options: nosniff — browsers must not MIME-sniff.
 * - Referrer-Policy: strict-origin-when-cross-origin.
 * - Content-Security-Policy (basic): only this origin, plus the CDNs the
 *   site itself needs. No inline scripts are used anywhere in the Blade
 *   views except the JSON-LD blocks, which are JSON (not executable JS)
 *   — so script-src 'self' is safe here. Images may come from the site's
 *   own domain, plus OpenStreetMap tiles (tile.openstreetmap.org) for
 *   the Leaflet map — the map library itself is bundled locally, so
 *   script-src stays 'self'. Bengali type comes from Google Fonts:
 *   the stylesheet from fonts.googleapis.com and font files from
 *   fonts.gstatic.com (style-src / font-src allow those two hosts).
 * - Permissions-Policy: camera/microphone/geolocation off (unused).
 * - Strict-Transport-Security: one year incl. subdomains. Browsers
 *   honour HSTS only over HTTPS, so local plain-HTTP development
 *   is unaffected.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; img-src 'self' data: https://tile.openstreetmap.org; font-src 'self' https://fonts.gstatic.com; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'"
        );

        return $response;
    }
}
