<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Image requests (cover + logo) share ONE flow and ONE table.
 * 'kind' is 'cover' for the existing cover-photo requests and
 * 'logo' for the new per-madrasah logo requests: same pending
 * approval, same admin review page, same queued compression.
 * Existing rows are all covers, so the default is 'cover'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cover_requests', function (Blueprint $table) {
            $table->string('kind')->default('cover')->after('path');
        });
    }

    public function down(): void
    {
        Schema::table('cover_requests', function (Blueprint $table) {
            $table->dropColumn('kind');
        });
    }
};
