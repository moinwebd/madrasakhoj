<?php

namespace App\Providers;

use App\Models\Madrasah;
use App\Policies\MadrasahPolicy;
use Illuminate\Support\Facades\Gate;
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
    }
}
