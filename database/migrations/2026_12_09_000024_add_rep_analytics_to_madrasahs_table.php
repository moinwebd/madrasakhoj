<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 additions to madrasahs:
 * - admission_info: free-text admission details (nullable — unknown
 *   stays empty, never invented).
 * - views_count: profile views, counted once per session per visitor
 *   and bot-filtered (see MadrasahController@show).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->text('admission_info')->nullable()->after('admission_open');
            $table->unsignedBigInteger('views_count')->default(0)->after('admission_info');
        });
    }

    public function down(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->dropColumn(['admission_info', 'views_count']);
        });
    }
};
