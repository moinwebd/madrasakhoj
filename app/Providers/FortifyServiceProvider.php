<?php

namespace App\Providers;

use App\Http\Responses\LoginResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

/**
 * Fortify — admin login only.
 *
 * No public registration, no password reset, no two-factor, no passkeys:
 * config/fortify.php has an empty 'features' array. Only the seeded admin
 * account can log in (see AdminUserSeeder). Fortify handles bcrypt password
 * checking, session regeneration on login, and login throttling/lockout
 * (5 attempts per minute per email+IP, then HTTP 429).
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Role-aware post-login redirect (see LoginResponse): admins
        // land on the admin panel, representatives on /protinihi.
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });
    }
}
