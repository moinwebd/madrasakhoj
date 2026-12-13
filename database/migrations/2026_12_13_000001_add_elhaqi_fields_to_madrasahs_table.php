<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Elhaqi number + affiliation board for Qawmi madrasahs (Moin,
 * 13 Dec 2026) — the Qawmi counterpart of EIIN: every madrasah
 * affiliated with a board (Befaqul Madaris, Gawhardanga Board…)
 * carries an elhaqi (affiliation) number under that board.
 * Admin-only identity fields, like EIIN.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->string('elhaqi_number', 20)->nullable()->after('eiin');
            $table->string('board', 100)->nullable()->after('elhaqi_number');
            $table->index('elhaqi_number');
        });
    }

    public function down(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->dropIndex(['elhaqi_number']);
            $table->dropColumn(['elhaqi_number', 'board']);
        });
    }
};
