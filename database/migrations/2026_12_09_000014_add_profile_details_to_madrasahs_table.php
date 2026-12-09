<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Profile detail fields (Phase 1, part 1). All nullable text —
     * shown on the profile only when a verified value exists.
     * Nothing is seeded here: no verified department / facility /
     * board data exists yet, so these stay empty until the admin
     * or a verified representative provides them.
     */
    public function up(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->text('departments')->nullable()->after('description');
            $table->text('facilities')->nullable()->after('departments');
            $table->text('boards')->nullable()->after('facilities');
        });
    }

    public function down(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->dropColumn(['departments', 'facilities', 'boards']);
        });
    }
};
