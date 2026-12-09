<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jobs section (Moin, 9 Dec 2026 12:34): madrasahs post teacher/staff
     * vacancies, users view jobs and apply, admin verifies each job before
     * publishing. Full apply flow comes after the MVP directory.
     *
     * Table is named `madrasah_jobs` (not `jobs`) because Laravel's default
     * queue migration already owns the `jobs` table.
     */
    public function up(): void
    {
        Schema::create('madrasah_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('madrasah_id')->constrained()->cascadeOnDelete();
            $table->string('type')->nullable(); // e.g. শিক্ষক, হিফজ শিক্ষক, অফিস সহকারী
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->string('salary_min')->nullable(); // kept as string: "আলোচনা সাপেক্ষে" is valid
            $table->string('salary_max')->nullable(); // never invent a figure — null means not given
            $table->date('deadline')->nullable();
            $table->text('description')->nullable();
            $table->string('contact')->nullable(); // phone / email to apply
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['madrasah_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('madrasah_jobs');
    }
};
