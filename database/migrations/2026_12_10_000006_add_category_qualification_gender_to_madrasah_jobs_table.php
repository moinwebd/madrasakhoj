<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Job categories + extra details (Moin, 10 Dec 2026).
 *
 * - category: structured role key (see Job::CATEGORIES) so /chakri
 *   can be filtered by পদ — e.g. muhtamim, hifz_teacher, principal,
 *   cook, accountant. Nullable: jobs filed before this change (and
 *   any job whose role fits nothing) simply have no category and
 *   never appear under a category filter. No data is invented.
 * - qualification: free text, e.g. "দাওরায়ে হাদীস সম্পন্ন".
 * - gender_requirement: 'male' / 'female' / 'any', nullable — only
 *   shown on the job when the rep sets it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('madrasah_jobs', function (Blueprint $table) {
            $table->string('category', 50)->nullable()->after('type');
            $table->text('qualification')->nullable()->after('description');
            $table->string('gender_requirement', 10)->nullable()->after('qualification');
            $table->index(['status', 'category']);
        });
    }

    public function down(): void
    {
        Schema::table('madrasah_jobs', function (Blueprint $table) {
            $table->dropIndex(['status', 'category']);
            $table->dropColumn(['category', 'qualification', 'gender_requirement']);
        });
    }
};
