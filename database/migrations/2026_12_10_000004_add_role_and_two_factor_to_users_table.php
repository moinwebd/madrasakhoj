<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Role for users.
 *
 * - role: 'super_admin' (destructive actions such as database restore)
 *   or 'admin' (everything else). Default 'admin'; the seeded admin
 *   account is upgraded to 'super_admin' by AdminUserSeeder.
 *
 * NOTE (10 Dec 2026, Moin's decision): two-factor authentication is
 * NOT wanted — the two_factor_* columns that this migration briefly
 * added were removed (see 2026_12_10_000005 migration, which drops
 * them from databases that already ran this file).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('admin')->after('is_admin');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
