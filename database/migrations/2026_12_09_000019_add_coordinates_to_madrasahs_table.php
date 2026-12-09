<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verified coordinates for the map (9 Dec 2026).
 *
 * Source: ~/workspace/madrasah-directory/research-coordinates.md —
 * only the 17 "sure" madrasahs get coordinates. The other 3
 * (Jamia Islamia Yunusia, Ar Rayhan, Bilchali Ebtedayee) stay NULL:
 * a wrong pin is worse than no pin. Never back-fill from
 * Madaris BD or from a district/town centre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            // Where the coordinates came from (e.g. "Wikipedia",
            // "Place listing (dskm.ac.bd)") — for admin verification.
            $table->string('coordinates_source')->nullable()->after('longitude');
        });
    }

    public function down(): void
    {
        Schema::table('madrasahs', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'coordinates_source']);
        });
    }
};
