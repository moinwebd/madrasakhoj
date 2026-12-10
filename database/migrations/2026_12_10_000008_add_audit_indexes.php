<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit indexes (Fix Worker A2, 10 Dec 2026): composite / single-column
 * indexes on the columns the public lists, admin dashboard and
 * premium / review flows actually filter or sort by. Plain
 * $table->index() calls — MySQL- and SQLite-compatible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->index(['verified', 'name_bn']);
            $table->index(['district_id', 'verified', 'name_bn']);
            $table->index(['upazila_id', 'verified', 'name_bn']);
            $table->index(['created_at']);
        });

        Schema::table('madrasah_jobs', function (Blueprint $table) {
            $table->index(['status', 'deadline']);
        });

        Schema::table('premium_requests', function (Blueprint $table) {
            $table->index(['status', 'expires_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index(['created_at']);
        });

        Schema::table('link_checks', function (Blueprint $table) {
            $table->index(['status']);
        });

        Schema::table('madrasah_update_requests', function (Blueprint $table) {
            $table->index(['status']);
        });

        Schema::table('cover_requests', function (Blueprint $table) {
            $table->index(['status']);
        });

        Schema::table('verification_requests', function (Blueprint $table) {
            $table->index(['status']);
        });

        Schema::table('job_applications', function (Blueprint $table) {
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->dropIndex(['verified', 'name_bn']);
            $table->dropIndex(['district_id', 'verified', 'name_bn']);
            $table->dropIndex(['upazila_id', 'verified', 'name_bn']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('madrasah_jobs', function (Blueprint $table) {
            $table->dropIndex(['status', 'deadline']);
        });

        Schema::table('premium_requests', function (Blueprint $table) {
            $table->dropIndex(['status', 'expires_at']);
            $table->dropIndex(['status', 'created_at']);
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });

        Schema::table('link_checks', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('madrasah_update_requests', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('cover_requests', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('verification_requests', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });
    }
};
