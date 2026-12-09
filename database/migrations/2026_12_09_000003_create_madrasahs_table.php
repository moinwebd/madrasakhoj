<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('madrasahs', function (Blueprint $table) {
            $table->id();
            $table->string('name');            // English / transliterated name
            $table->string('name_bn')->nullable(); // Bengali name
            $table->string('slug')->unique();
            // Moin, 9 Dec 2026 12:33 — ALL six types (was Alia/Qawmi only before):
            // alia, qawmi, nurani, hifz, kindergarten, ebtedayee
            $table->enum('type', ['alia', 'qawmi', 'nurani', 'hifz', 'kindergarten', 'ebtedayee']);
            // Nullable on purpose: gender is unknown for many madrasahs —
            // never guess it (11 of the first 20 have no verified gender).
            $table->enum('gender', ['boys', 'girls', 'both'])->nullable();
            // Highest level offered; Hifz/Dakhil/Alim/Fazil/Kamil.
            // Stored as a plain string (nullable) so a madrasah can later hold
            // several levels; keep single highest level for MVP.
            $table->string('level')->nullable();
            $table->boolean('residential')->nullable(); // null = unknown, not "no"
            $table->boolean('admission_open')->default(false);
            $table->string('address')->nullable();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            // Everything below is nullable on purpose: Moin's data rule is
            // "only verified info — never invent fees/dates/numbers; leave gaps empty".
            $table->unsignedSmallInteger('founded_year')->nullable();
            $table->string('muhtamim')->nullable(); // মুহতামিম / অধ্যক্ষ (principal)
            $table->unsignedInteger('teachers_count')->nullable();
            $table->unsignedInteger('students_count')->nullable();
            $table->text('description')->nullable();
            $table->boolean('verified')->default(false); // admin verifies before publishing
            $table->timestamps();

            $table->index(['type', 'verified']);
            $table->index(['district_id', 'verified']);
            $table->index(['division_id', 'verified']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('madrasahs');
    }
};
