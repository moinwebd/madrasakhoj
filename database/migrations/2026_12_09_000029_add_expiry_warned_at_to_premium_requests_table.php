<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Premium expiry-warning stamp. SendPremiumExpiryNotifications
 * only warns about a premium once — this timestamp records that
 * the warning went out, so a daily scheduler re-run (or a manual
 * re-run of madrasakhoj:premium-expiring) never sends duplicates.
 * Null means "not warned yet".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('premium_requests', function (Blueprint $table) {
            $table->timestamp('expiry_warned_at')->nullable()->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('premium_requests', function (Blueprint $table) {
            $table->dropColumn('expiry_warned_at');
        });
    }
};
