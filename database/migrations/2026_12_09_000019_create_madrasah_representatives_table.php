<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Representative accounts (Phase 2 — Madrasah Management Portal).
 * A representative is a user the ADMIN links to a madrasah (by email,
 * from the admin madrasah detail page). Public registration stays
 * OFF — accounts are only ever created by the admin. An approved
 * representative may manage ONLY their own madrasah, and only
 * through update requests that the admin approves.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('madrasah_representatives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('madrasah_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('approved'); // pending / approved / rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'madrasah_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('madrasah_representatives');
    }
};
