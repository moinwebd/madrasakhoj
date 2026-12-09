<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Premium listing plans (advertising). Prices, durations and slot
 * limits are DATA in this table — the admin changes them from the
 * dashboard (/admin/premium-plans), never by editing code.
 *
 * Placements: homepage (highest price), listing (search-top), district
 * (district / upazila / city page top), map (gold map pin — a free
 * add-on included with any active premium placement).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('premium_plans', function (Blueprint $table) {
            $table->id();
            $table->string('placement'); // homepage | listing | district | map
            $table->string('name');
            $table->unsignedInteger('price_bdt'); // price in BDT, 0 = free add-on
            $table->unsignedInteger('duration_days');
            $table->unsignedTinyInteger('max_slots')->default(3);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('premium_plans');
    }
};
