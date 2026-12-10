<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-madrasah logo (profile header). Mirrors the cover-image
 * columns exactly: one logo per madrasah, nullable, stored as a
 * compressed WebP under storage/app/public/logos/ (see
 * App\Support\CoverImage). No logo exists in the seed data — a
 * profile without one shows the default institutional icon, never
 * a fake logo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->string('logo_image_path')->nullable()->after('cover_image_height');
            $table->unsignedSmallInteger('logo_image_width')->nullable()->after('logo_image_path');
            $table->unsignedSmallInteger('logo_image_height')->nullable()->after('logo_image_width');
        });
    }

    public function down(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->dropColumn(['logo_image_path', 'logo_image_width', 'logo_image_height']);
        });
    }
};
