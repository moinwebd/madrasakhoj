<?php

namespace App\Providers;

use App\Models\Madrasah;
use App\Models\User;
use App\Policies\MadrasahPolicy;
use App\Support\AdminLog;
use App\View\Composers\AdminSidebarComposer;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Phase 2 portal: admin manages everything; an approved
        // representative manages only their own madrasah.
        Gate::policy(Madrasah::class, MadrasahPolicy::class);

        // Admin sidebar: live pending counts on every admin page.
        View::composer('layouts.admin', AdminSidebarComposer::class);

        // Admin login attempts (success + failure) go to the admin audit
        // trail (activity_logs, admin-only). Only admin accounts are
        // logged; passwords and tokens are never logged.
        Event::listen(Login::class, function (Login $event) {
            if (! $event->user->is_admin) {
                return;
            }
            AdminLog::record('auth.login', null, 'সফল লগইন: '.$event->user->email, $event->user);
        });
        Event::listen(Failed::class, function (Failed $event) {
            $user = $event->user
                ?? User::where('email', $event->credentials['email'] ?? null)->first();
            if (! $user?->is_admin) {
                return;
            }
            AdminLog::record('auth.login_failed', null, 'ব্যর্থ লগইন চেষ্টা: '.$user->email, $user);
        });
    }
}
