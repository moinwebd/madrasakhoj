<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Roles + two-factor groundwork for users.
 *
 * - role: 'super_admin' (destructive actions such as database restore)
 *   or 'admin' (everything else). Default 'admin'; the seeded admin
 *   account is upgraded to 'super_admin' by AdminUserSeeder.
 * - two_factor_* columns: GROUNDWORK ONLY. Two-factor authentication
 *   is NOT enabled (Fortify features list is empty and the google2fa
 *   packages are not installed). The columns exist so enrolment UI
 *   can be added later without a data migration — see README "Security".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('admin')->after('is_admin');
            $table->text('two_factor_secret')->nullable()->after('remember_token');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']);
        });
    }
};
