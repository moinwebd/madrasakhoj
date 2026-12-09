<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Seeder;

/**
 * Seeds city pages for Bangladesh's 12 city-corporation cities
 * (Dhaka North + Dhaka South count as one city, Dhaka).
 * Bogura City Corporation was approved in May 2026 — the
 * 13th city corporation, 12th distinct city.
 *
 * Source: Wikipedia "List of city corporations in Bangladesh".
 * Each city maps to its district; the city page lists that
 * district's verified madrasahs as the city and surrounding
 * area's madrasahs.
 */
class CitySeeder extends Seeder
{
    public function run(): void
    {
        // [district_slug, name_en, name_bn]
        $rows = [
            ['dhaka', 'Dhaka', 'ঢাকা'],
            ['chattogram', 'Chattogram', 'চট্টগ্রাম'],
            ['khulna', 'Khulna', 'খুলনা'],
            ['rajshahi', 'Rajshahi', 'রাজশাহী'],
            ['sylhet', 'Sylhet', 'সিলেট'],
            ['barishal', 'Barishal', 'বরিশাল'],
            ['rangpur', 'Rangpur', 'রংপুর'],
            ['mymensingh', 'Mymensingh', 'ময়মনসিংহ'],
            ['cumilla', 'Cumilla', 'কুমিল্লা'],
            ['narayanganj', 'Narayanganj', 'নারায়ণগঞ্জ'],
            ['gazipur', 'Gazipur', 'গাজীপুর'],
            ['bogura', 'Bogura', 'বগুড়া'],
        ];

        $districts = District::all()->keyBy('slug');

        foreach ($rows as [$districtSlug, $nameEn, $nameBn]) {
            $district = $districts[$districtSlug] ?? null;
            if (! $district) {
                throw new \RuntimeException("District slug not found: {$districtSlug}");
            }

            City::firstOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($nameEn)],
                [
                    'district_id' => $district->id,
                    'name_en' => $nameEn,
                    'name_bn' => $nameBn,
                ],
            );
        }
    }
}
