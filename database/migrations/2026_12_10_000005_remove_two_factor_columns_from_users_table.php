<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remove the two-factor columns (Moin's decision, 10 Dec 2026:
 * 2FA is not wanted).
 *
 * The columns were added by 2026_12_10_000004 and that migration
 * has since been edited to no longer create them. This migration
 * drops them from databases that already ran the old version
 * (e.g. a local PC that migrated before this change). Fresh
 * databases never get the columns at all.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    public function down(): void
    {
        // 2FA is intentionally removed; nothing to restore.
    }
};
