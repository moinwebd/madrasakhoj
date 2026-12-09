<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            // Nullable: only set when the madrasah's upazila is
            // confidently known from its verified address. Dhaka
            // city madrasahs sit in thanas, not upazilas.
            $table->foreignId('upazila_id')->nullable()->after('district_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('upazila_id');
        });
    }
};
