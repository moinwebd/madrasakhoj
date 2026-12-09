<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contact-click log (Phase 2 analytics). One row per counted click
 * on a profile's phone / email / website link. No personal data is
 * stored — only the madrasah, the channel and the time. Counting is
 * bot-filtered and once per session per madrasah+channel (see
 * ContactClickController).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('madrasah_id')->constrained()->cascadeOnDelete();
            $table->string('channel'); // phone / email / website
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_clicks');
    }
};
