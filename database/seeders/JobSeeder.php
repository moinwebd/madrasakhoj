<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Jobs seed — intentionally EMPTY.
 *
 * Do NOT invent fake jobs. Real vacancies are posted by madrasahs
 * and published only after admin approval (status = approved).
 * When the first real, verified job is available, add it here with
 * madrasah_id, title, type, district, salary (or null), deadline
 * (or null), description and contact — all from the madrasah itself.
 */
class JobSeeder extends Seeder
{
    public function run(): void
    {
        // TODO: add the first real, verified job here when a madrasah posts one.
    }
}
