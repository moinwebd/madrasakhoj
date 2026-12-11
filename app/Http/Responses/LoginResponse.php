<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

/**
 * Role-aware post-login redirect (Moin, 10 Dec 2026).
 *
 * The public /login is for MADRASAH REPRESENTATIVES only — admins
 * are rejected there (see FortifyServiceProvider) and log in at the
 * dedicated admin login page instead. After a successful login:
 *
 * - representative (approved rep link) → /protinidhi — NEVER an
 *   admin URL, even if that was the intended URL;
 * - registered but not yet approved (pending/rejected submission)
 *   → /protinidhi/apekkha, the "awaiting approval" page;
 * - admin (only reachable through non-/login flows) → the admin
 *   dashboard, or the admin URL they originally asked for (only if
 *   it is really under the ADMIN_PATH slug);
 * - any other logged-in user (no role) → the homepage.
 *
 * This replaces Fortify's static 'home' for logins; the 'home'
 * config value stays as a fallback for other Fortify flows.
 */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = $request->user();

        if ($user?->is_admin) {
            $intended = $request->session()->pull('url.intended');

            if (is_string($intended) && $this->isAdminUrl($intended, $request->getHost())) {
                return redirect()->to($intended);
            }

            return redirect()->route('admin.dashboard');
        }

        if ($user?->isRepresentative()) {
            return redirect()->route('rep.dashboard');
        }

        if ($user && ($user->hasPendingRegistration() || $user->latestRegistrationSubmission())) {
            return redirect()->route('rep.pending');
        }

        return redirect()->route('home');
    }

    /**
     * True when the URL's path is the admin panel or below it AND
     * the URL is on this host (relative, or an absolute URL to the
     * same host). url.intended is set server-side, but a host check
     * is cheap defense-in-depth: an absolute URL to another host
     * must never redirect an admin away after login.
     */
    private function isAdminUrl(string $url, ?string $host = null): bool
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $prefix = '/'.config('admin.path');

        if ($path !== $prefix && ! str_starts_with($path, $prefix.'/')) {
            return false;
        }

        $urlHost = parse_url($url, PHP_URL_HOST);
        if ($urlHost === null || $urlHost === '') {
            return true;
        }

        return strtolower($urlHost) === strtolower($host ?? request()->getHost());
    }
}
