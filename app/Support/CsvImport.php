<?php

namespace App\Support;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\Upazila;
use Illuminate\Support\Str;

/**
 * Bulk CSV import (Phase 3). Plain PHP CSV handling — no heavy package.
 *
 * Headers are accepted in English or Bengali. Every row is validated
 * before anything is imported; rows with errors are listed in the
 * preview and never imported. Imported madrasahs are always created
 * with verified=false — the admin verifies them separately.
 */
class CsvImport
{
    public const MAX_ROWS = 500;

    /** Header (lowercased, trimmed) → internal field. */
    public const HEADERS = [
        'name' => 'name',
        'নাম' => 'name',
        'name_bn' => 'name_bn',
        'বাংলা নাম' => 'name_bn',
        'type' => 'type',
        'ধরন' => 'type',
        'district' => 'district',
        'জেলা' => 'district',
        'upazila' => 'upazila',
        'উপজেলা' => 'upazila',
        'address' => 'address',
        'ঠিকানা' => 'address',
        'phone' => 'phone',
        'ফোন' => 'phone',
        'email' => 'email',
        'ইমেইল' => 'email',
        'website' => 'website',
        'ওয়েবসাইট' => 'website',
        'founded_year' => 'founded_year',
        'প্রতিষ্ঠার সাল' => 'founded_year',
        'muhtamim' => 'muhtamim',
        'মুহতামিম' => 'muhtamim',
        'teachers_count' => 'teachers_count',
        'শিক্ষক সংখ্যা' => 'teachers_count',
        'students_count' => 'students_count',
        'ছাত্র সংখ্যা' => 'students_count',
        'gender' => 'gender',
        'লিঙ্গ' => 'gender',
        'level' => 'level',
        'স্তর' => 'level',
        'residential' => 'residential',
        'আবাসিক' => 'residential',
        'admission_open' => 'admission_open',
        'ভর্তি চলছে' => 'admission_open',
        'eiin' => 'eiin',
        'description' => 'description',
        'বিবরণ' => 'description',
        'departments' => 'departments',
        'বিভাগসমূহ' => 'departments',
        'facilities' => 'facilities',
        'সুবিধা' => 'facilities',
        'boards' => 'boards',
        'শিক্ষা বোর্ড' => 'boards',
    ];

    /**
     * Parse a CSV file into associative rows. Throws on unreadable file,
     * missing headers, or more than MAX_ROWS rows.
     *
     * @return array{rows: array<int, array<string, string|null>>}
     */
    public static function parse(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new \RuntimeException('CSV ফাইলটি খোলা যাচ্ছে না।');
        }

        // Strip a UTF-8 BOM if present.
        $first = fgets($handle);
        if ($first === false) {
            fclose($handle);
            throw new \RuntimeException('CSV ফাইলটি খালি।');
        }
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $headerRow = str_getcsv($first);

        $headers = [];
        foreach ($headerRow as $h) {
            $key = mb_strtolower(trim((string) $h), 'UTF-8');
            $headers[] = self::HEADERS[$key] ?? null;
        }

        if (! in_array('name', $headers, true) && ! in_array('name_bn', $headers, true)) {
            fclose($handle);
            throw new \RuntimeException('CSV-এ নাম (name / বাংলা নাম) কলাম থাকতে হবে।');
        }
        if (! in_array('type', $headers, true) || ! in_array('district', $headers, true)) {
            fclose($handle);
            throw new \RuntimeException('CSV-এ ধরন (type) ও জেলা (district) কলাম থাকতে হবে।');
        }

        $rows = [];
        while (($line = fgetcsv($handle)) !== false) {
            if (count(array_filter($line, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // skip blank lines
            }
            $row = [];
            foreach ($headers as $i => $field) {
                if ($field !== null) {
                    $row[$field] = isset($line[$i]) ? trim((string) $line[$i]) : null;
                }
            }
            $rows[] = $row;
            if (count($rows) > self::MAX_ROWS) {
                fclose($handle);
                throw new \RuntimeException('একবারে সর্বোচ্চ '.self::MAX_ROWS.'টি সারি আমদানি করা যায়।');
            }
        }
        fclose($handle);

        return ['rows' => $rows];
    }

    /**
     * Validate one parsed row.
     *
     * @return array{data: array<string, mixed>, errors: array<int, string>}
     */
    public static function validateRow(array $row): array
    {
        $errors = [];
        $data = [];

        $name = self::blankToNull($row['name'] ?? null);
        $nameBn = self::blankToNull($row['name_bn'] ?? null);
        if ($name === null && $nameBn === null) {
            $errors[] = 'নাম দিতে হবে।';
        }
        $data['name'] = $name ?? $nameBn;
        $data['name_bn'] = $nameBn;

        $type = mb_strtolower(trim((string) ($row['type'] ?? '')), 'UTF-8');
        $typeKey = array_search($type, array_map(fn ($v) => mb_strtolower($v, 'UTF-8'), Madrasah::TYPES), true);
        if ($type === '' || ! isset(Madrasah::TYPES[$type]) && $typeKey === false) {
            $errors[] = 'ধরন সঠিক নয় (alia / qawmi / nurani / hifz / kindergarten / ebtedayee)।';
        } else {
            $data['type'] = isset(Madrasah::TYPES[$type]) ? $type : $typeKey;
        }

        $district = self::findDistrict($row['district'] ?? null);
        if ($district === null) {
            $errors[] = 'জেলা পাওয়া যায়নি।';
        } else {
            $data['district_id'] = $district->id;
            $data['division_id'] = $district->division_id;
        }

        $upazilaRaw = self::blankToNull($row['upazila'] ?? null);
        if ($upazilaRaw !== null && $district !== null) {
            $upazila = self::findUpazila($upazilaRaw, $district->id);
            if ($upazila === null) {
                $errors[] = 'উপজেলা এই জেলার মধ্যে পাওয়া যায়নি।';
            } else {
                $data['upazila_id'] = $upazila->id;
            }
        }

        $data['address'] = self::blankToNull($row['address'] ?? null);
        $data['phone'] = self::blankToNull($row['phone'] ?? null);

        $email = self::blankToNull($row['email'] ?? null);
        if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'ইমেইল ঠিকানা সঠিক নয়।';
        }
        $data['email'] = $email;

        $website = self::blankToNull($row['website'] ?? null);
        if ($website !== null) {
            if (! preg_match('#^https?://#i', $website)) {
                $website = 'https://'.$website;
            }
            if (! filter_var($website, FILTER_VALIDATE_URL)) {
                $errors[] = 'ওয়েবসাইটের ঠিকানা সঠিক নয়।';
            }
        }
        $data['website'] = $website;

        $year = self::blankToNull($row['founded_year'] ?? null);
        if ($year !== null) {
            $year = Duplicates::latinDigits($year);
            if (! ctype_digit($year) || (int) $year < 1700 || (int) $year > (int) date('Y')) {
                $errors[] = 'প্রতিষ্ঠার সাল সঠিক নয়।';
            } else {
                $data['founded_year'] = (int) $year;
            }
        }

        foreach (['teachers_count', 'students_count'] as $countField) {
            $v = self::blankToNull($row[$countField] ?? null);
            if ($v !== null) {
                $v = Duplicates::latinDigits($v);
                if (! ctype_digit($v)) {
                    $errors[] = ($countField === 'teachers_count' ? 'শিক্ষক' : 'ছাত্র').' সংখ্যা সঠিক নয়।';
                } else {
                    $data[$countField] = (int) $v;
                }
            }
        }

        $gender = self::matchLabel($row['gender'] ?? null, Madrasah::GENDERS);
        if (($row['gender'] ?? null) !== null && trim((string) $row['gender']) !== '' && $gender === null) {
            $errors[] = 'লিঙ্গ সঠিক নয় (ছেলে / মেয়ে / ছেলে ও মেয়ে)।';
        }
        $data['gender'] = $gender;

        $level = self::matchLabel($row['level'] ?? null, Madrasah::LEVELS);
        if (($row['level'] ?? null) !== null && trim((string) $row['level']) !== '' && $level === null) {
            $errors[] = 'স্তর সঠিক নয়।';
        }
        $data['level'] = $level;

        $data['residential'] = self::parseBool($row['residential'] ?? null);
        // admission_open is NOT NULL in the madrasahs table.
        $data['admission_open'] = self::parseBool($row['admission_open'] ?? null) ?? false;

        $data['muhtamim'] = self::blankToNull($row['muhtamim'] ?? null);
        $data['eiin'] = self::blankToNull($row['eiin'] ?? null);
        $data['description'] = self::blankToNull($row['description'] ?? null);
        $data['departments'] = self::blankToNull($row['departments'] ?? null);
        $data['facilities'] = self::blankToNull($row['facilities'] ?? null);
        $data['boards'] = self::blankToNull($row['boards'] ?? null);

        return ['data' => $data, 'errors' => $errors];
    }

    /** Build the attributes for Madrasah::create from validated data. */
    public static function makeAttributes(array $data): array
    {
        $slug = Str::slug($data['name'] ?? $data['name_bn'] ?? 'madrasah');
        if ($slug === '') {
            $slug = 'madrasah';
        }
        $base = $slug;
        $i = 2;
        while (Madrasah::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return array_merge($data, [
            'slug' => $slug,
            'verified' => false,
            'source' => 'csv-import',
            'data_notes' => 'CSV থেকে আমদানি — যাচাই বাকি।',
        ]);
    }

    private static function blankToNull(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' || $value === null ? null : $value;
    }

    private static function findDistrict(?string $raw): ?District
    {
        $raw = self::blankToNull($raw);
        if ($raw === null) {
            return null;
        }

        return District::where('slug', $raw)
            ->orWhere('name_bn', $raw)
            ->orWhere('name_en', $raw)
            ->first();
    }

    private static function findUpazila(string $raw, int $districtId): ?Upazila
    {
        return Upazila::where('district_id', $districtId)
            ->where(fn ($q) => $q->where('slug', $raw)
                ->orWhere('name_bn', $raw)
                ->orWhere('name_en', $raw))
            ->first();
    }

    /** Match a value against enum keys or their Bengali labels. */
    private static function matchLabel(?string $raw, array $map): ?string
    {
        $raw = self::blankToNull($raw);
        if ($raw === null) {
            return null;
        }
        $lower = mb_strtolower($raw, 'UTF-8');
        foreach ($map as $key => $label) {
            if ($key === $lower || mb_strtolower($label, 'UTF-8') === $lower) {
                return $key;
            }
        }

        return null;
    }

    /** হ্যাঁ/yes/1/true → true; না/no/0/false → false; খালি → null. */
    private static function parseBool(?string $raw): ?bool
    {
        $raw = self::blankToNull($raw);
        if ($raw === null) {
            return null;
        }
        $lower = mb_strtolower(Duplicates::latinDigits($raw), 'UTF-8');

        return in_array($lower, ['হ্যাঁ', 'হ্যা', 'yes', 'y', '1', 'true', 'সত্য'], true)
            ? true
            : (in_array($lower, ['না', 'no', 'n', '0', 'false', 'মিথ্যা'], true) ? false : null);
    }
}
