<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upazila_id')->constrained()->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_bn');
            // Composite slug: {upazila-slug}-{union-slug}, e.g.
            // cumilla-debidwar-barkamta. Union names repeat across
            // upazilas, so the plain name slug is not unique.
            $table->string('slug')->unique();
            // BBS geocode (BD + division + district + upazila +
            // union), e.g. BD20194095. Null for the 147 unions the
            // source could not match to the official BBS list.
            $table->string('bbs_code')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unions');
    }
};
