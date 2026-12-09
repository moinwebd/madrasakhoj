<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Verification transparency (research recommendation, 9 Dec 2026):
     * every profile shows its source and last-verified date, and any
     * conflicting/unverified detail is flagged in `data_notes` instead of
     * picking one side — e.g. the 3 founding-year conflicts
     * (Tamirul Millat 1963 vs 1964; Hathazari 1896 vs 1901;
     * Rahmania 1986 vs 1988).
     */
    public function up(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->string('eiin')->nullable()->after('website'); // BMEB EIIN, when known
            $table->string('source')->nullable()->after('eiin'); // e.g. Wikipedia / official site
            $table->date('last_verified_at')->nullable()->after('source');
            $table->text('data_notes')->nullable()->after('last_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->dropColumn(['eiin', 'source', 'last_verified_at', 'data_notes']);
        });
    }
};
