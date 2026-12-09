<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One table for both public flows (Phase 2):
     * - kind = 'new_madrasah': a visitor submits a madrasah to be listed.
     * - kind = 'claim': "এই প্রোফাইলটি আমার" — someone claims a profile.
     *
     * Everything stays pending until an admin reviews it. Approving a
     * new-madrasah submission creates a Madrasah with verified=false; the
     * admin verifies it separately. Approving a claim NEVER changes the
     * profile automatically.
     */
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->enum('kind', ['new_madrasah', 'claim']);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

            // New-madrasah fields (nullable for claims).
            $table->string('name')->nullable();       // English / transliterated name
            $table->string('name_bn')->nullable();
            $table->enum('type', ['alia', 'qawmi', 'nurani', 'hifz', 'kindergarten', 'ebtedayee'])->nullable();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('upazila_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->unsignedSmallInteger('founded_year')->nullable();
            $table->string('level')->nullable();
            $table->enum('gender', ['boys', 'girls', 'both'])->nullable();
            $table->boolean('residential')->nullable();
            $table->string('muhtamim')->nullable();
            $table->text('description')->nullable();

            // Claim fields (nullable for new-madrasah submissions).
            $table->foreignId('madrasah_id')->nullable()->constrained()->nullOnDelete();
            $table->string('claimant_name')->nullable();
            $table->string('claimant_phone')->nullable();
            $table->string('claimant_email')->nullable();
            $table->string('relation')->nullable(); // e.g. মুহতামিম, শিক্ষক, পরিচালনা কমিটি
            $table->text('message')->nullable();

            // Admin review.
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['kind', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
