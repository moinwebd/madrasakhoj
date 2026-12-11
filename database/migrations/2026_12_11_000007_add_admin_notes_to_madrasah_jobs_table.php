<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rejection reason on jobs (Task B, 11 Dec 2026).
 *
 * - admin_notes: nullable free text, e.g. why the admin rejected a
 *   representative's job posting. Nullable: jobs decided before
 *   this change simply have no reason and never show one. No data
 *   is invented.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('madrasah_jobs', function (Blueprint $table) {
            $table->text('admin_notes')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('madrasah_jobs', function (Blueprint $table) {
            $table->dropColumn('admin_notes');
        });
    }
};
