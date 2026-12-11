<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('villages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('union_id')->constrained()->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_bn');
            // Composite slug: {union-slug}-{village-slug}. Village
            // names repeat across unions, so the plain name slug is
            // not unique.
            $table->string('slug')->unique();
            // BBS geocode (BD + division + district + upazila +
            // union + mauza + village), e.g. BD20194095001001.
            // Null until verified village data is seeded.
            $table->string('bbs_code')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villages');
    }
};
