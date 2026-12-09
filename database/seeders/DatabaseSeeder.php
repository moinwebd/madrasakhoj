<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Order matters: divisions/districts first (madrasahs reference them).
     * No test user is created — admin login comes with the auth step.
     */
    public function run(): void
    {
        $this->call([
            DivisionDistrictSeeder::class,
            UpazilaSeeder::class,
            CitySeeder::class,
            MadrasahSeeder::class,
            JobSeeder::class,
        ]);
    }
}
