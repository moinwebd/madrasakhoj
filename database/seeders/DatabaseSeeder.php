<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Order matters: divisions/districts first (madrasahs reference them).
     * The admin user is created last (AdminUserSeeder). No fake notices,
     * submissions or job applications are seeded — those come from real use.
     */
    public function run(): void
    {
        $this->call([
            DivisionDistrictSeeder::class,
            UpazilaSeeder::class,
            UnionSeeder::class,
            VillageSeeder::class,
            CitySeeder::class,
            MadrasahSeeder::class,
            JobSeeder::class,
            PremiumPlanSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
