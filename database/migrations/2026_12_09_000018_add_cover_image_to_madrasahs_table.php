<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cover image: ONE compressed photo per madrasah (not a gallery).
 * The path is relative to the public disk (storage/app/public),
 * e.g. "covers/hathazari-madrasah-Ab3dEf9kLm.webp". Width/height
 * are stored so views can render width/height attributes without
 * reading the file. All three stay NULL when there is no cover —
 * the profile then shows no image at all, never a placeholder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->string('cover_image_path')->nullable()->after('boards');
            $table->unsignedSmallInteger('cover_image_width')->nullable()->after('cover_image_path');
            $table->unsignedSmallInteger('cover_image_height')->nullable()->after('cover_image_width');
        });
    }

    public function down(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->dropColumn(['cover_image_path', 'cover_image_width', 'cover_image_height']);
        });
    }
};
