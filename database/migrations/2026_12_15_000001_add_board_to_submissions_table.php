<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Board picked on the public submission (/joma) and registration
 * (/nibondhon) forms. Copied onto the madrasah when the submission
 * is approved (SubmissionReview).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->string('board', 100)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn('board');
        });
    }
};
