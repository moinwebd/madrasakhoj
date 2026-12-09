<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Job applications (Phase 2, small flow). Stored in the database only —
     * no email is sent (BDIX plans forbid bulk SMTP, and this site must not
     * send mail from the server). The admin reads applications in /admin.
     */
    public function up(): void
    {
        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('madrasah_jobs')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone');
            $table->text('message')->nullable();
            $table->enum('status', ['pending', 'reviewed'])->default('pending');
            $table->timestamps();

            $table->index(['job_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};
