<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE madrasahs MODIFY type ENUM('alia','qawmi','salafi','nurani','hifz','kindergarten','ebtedayee') NOT NULL");
            DB::statement("ALTER TABLE submissions MODIFY type ENUM('alia','qawmi','salafi','nurani','hifz','kindergarten','ebtedayee') NULL");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("UPDATE madrasahs SET type='qawmi' WHERE type='salafi'");
            DB::statement("UPDATE submissions SET type='qawmi' WHERE type='salafi'");
            DB::statement("ALTER TABLE madrasahs MODIFY type ENUM('alia','qawmi','nurani','hifz','kindergarten','ebtedayee') NOT NULL");
            DB::statement("ALTER TABLE submissions MODIFY type ENUM('alia','qawmi','nurani','hifz','kindergarten','ebtedayee') NULL");
        }
    }
};
