<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Broken-link monitoring (Phase 3): one row per madrasah (updated on
 * every check run). Status: ok | broken | unreachable. Only updated by
 * the `madrasakhoj:check-links` artisan command — never on web requests.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('link_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('madrasah_id')->constrained()->cascadeOnDelete();
            $table->string('url');
            $table->string('status', 20)->default('unreachable'); // ok | broken | unreachable
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->unique('madrasah_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_checks');
    }
};
