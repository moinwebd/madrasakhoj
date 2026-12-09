<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cover-image requests (Phase 2). A representative uploads a
 * replacement cover; the converted WebP is stored under
 * covers/pending/ and stays PENDING until the admin approves it —
 * only then does it replace the live cover. Same pipeline as the
 * admin upload: max 2 MB, auto-compressed to a WebP of 200 KB or
 * less (see App\Support\CoverImage).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cover_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('madrasah_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->string('status')->default('pending'); // pending / approved / rejected
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cover_requests');
    }
};
