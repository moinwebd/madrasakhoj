<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upazilas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained()->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_bn');
            // Composite slug: {district-slug}-{upazila-slug}, e.g.
            // chattogram-hathazari. Upazila names repeat across
            // districts (Shibganj, Pirganj, Kaliganj...), so the
            // plain name slug is not unique.
            $table->string('slug')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upazilas');
    }
};
