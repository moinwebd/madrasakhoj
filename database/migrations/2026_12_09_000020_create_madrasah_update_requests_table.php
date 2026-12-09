<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Profile update requests (Phase 2). A representative NEVER edits
 * the live profile directly — they submit field changes as JSON and
 * the admin approves (applies them) or rejects. Nothing here is
 * public until the admin acts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('madrasah_update_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('madrasah_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('changes');
            $table->string('status')->default('pending'); // pending / approved / rejected
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('madrasah_update_requests');
    }
};
