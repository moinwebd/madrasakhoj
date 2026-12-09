<?php

namespace App\Support;

use App\Models\Madrasah;
use Illuminate\Support\Collection;

/**
 * Duplicate detection (Phase 3). Two signals, both conservative:
 * - Same normalized name in the same district.
 * - Same normalized phone number (any district).
 *
 * Normalization removes spacing/punctuation/case differences and
 * converts Bengali digits to Latin, so "জামিয়া  কুরআনিয়া" and
 * "জামিয়া কুরআনিয়া" match, and "০১৭০০০০০০০০" matches "01700000000".
 * Nothing is ever auto-merged — candidates are shown to the admin.
 */
class Duplicates
{
    /** Bengali digits → Latin digits. */
    public static function latinDigits(string $value): string
    {
        return strtr($value, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);
    }

    /** Lowercase, digits normalized, only letters+numbers kept. */
    public static function normalizeName(?string $name): string
    {
        if ($name === null || trim($name) === '') {
            return '';
        }

        $name = mb_strtolower(self::latinDigits(trim($name)), 'UTF-8');

        return (string) preg_replace('/[^\p{L}\p{N}]+/u', '', $name);
    }

    /** Digits only, country code + leading zeros stripped. Empty when no digits. */
    public static function normalizePhone(?string $phone): string
    {
        if ($phone === null || trim($phone) === '') {
            return '';
        }

        $digits = (string) preg_replace('/\D+/', '', self::latinDigits($phone));

        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 3);
        }

        return ltrim($digits, '0');
    }

    /**
     * Find existing madrasahs that look like duplicates of a new row.
     * $row: ['name' => ?, 'name_bn' => ?, 'district_id' => ?, 'phone' => ?]
     * Returns [['madrasah' => Madrasah, 'reasons' => ['name'|'phone']], ...].
     */
    public static function findForRow(array $row): array
    {
        $candidates = [];
        $districtId = $row['district_id'] ?? null;
        $names = array_filter([
            self::normalizeName($row['name'] ?? null),
            self::normalizeName($row['name_bn'] ?? null),
        ]);
        $phone = self::normalizePhone($row['phone'] ?? null);

        if ($names === [] && $phone === '') {
            return [];
        }

        $madrasahs = Madrasah::query()
            ->when($districtId, fn ($q) => $q->where('district_id', $districtId))
            ->when(! $districtId && $phone !== '', fn ($q) => $q->whereNotNull('phone'))
            ->get();

        // Phone matches can be in any district, so fetch phone candidates
        // separately when the district filter would hide them.
        if ($districtId && $phone !== '') {
            $madrasahs = $madrasahs->merge(
                Madrasah::whereNotNull('phone')->where('district_id', '!=', $districtId)->get()
            )->unique('id');
        }

        foreach ($madrasahs as $m) {
            $reasons = [];

            if ($names !== []) {
                $existing = array_filter([
                    self::normalizeName($m->name),
                    self::normalizeName($m->name_bn),
                ]);
                if (array_intersect($names, $existing) !== []) {
                    $reasons[] = 'name';
                }
            }

            if ($phone !== '' && self::normalizePhone($m->phone) !== '' && self::normalizePhone($m->phone) === $phone) {
                $reasons[] = 'phone';
            }

            if ($reasons !== []) {
                $candidates[] = ['madrasah' => $m, 'reasons' => $reasons];
            }
        }

        return $candidates;
    }

    /** Find duplicate candidates for an existing madrasah. */
    public static function findForMadrasah(Madrasah $madrasah): array
    {
        $found = self::findForRow([
            'name' => $madrasah->name,
            'name_bn' => $madrasah->name_bn,
            'district_id' => $madrasah->district_id,
            'phone' => $madrasah->phone,
        ]);

        return array_values(array_filter($found, fn ($c) => $c['madrasah']->id !== $madrasah->id));
    }

    /**
     * All suspected duplicate pairs in the database.
     * Returns [['a' => Madrasah, 'b' => Madrasah, 'reasons' => [...]], ...].
     * Small data set (tens of madrasahs) — O(n²) in PHP is fine.
     */
    public static function findAll(): array
    {
        $pairs = [];
        /** @var Collection<int, Madrasah> $all */
        $all = Madrasah::orderBy('id')->get();

        foreach ($all as $i => $a) {
            foreach ($all->slice($i + 1) as $b) {
                $reasons = [];

                if ($a->district_id && $a->district_id === $b->district_id) {
                    $aNames = array_filter([self::normalizeName($a->name), self::normalizeName($a->name_bn)]);
                    $bNames = array_filter([self::normalizeName($b->name), self::normalizeName($b->name_bn)]);
                    if ($aNames !== [] && array_intersect($aNames, $bNames) !== []) {
                        $reasons[] = 'name';
                    }
                }

                $aPhone = self::normalizePhone($a->phone);
                $bPhone = self::normalizePhone($b->phone);
                if ($aPhone !== '' && $aPhone === $bPhone) {
                    $reasons[] = 'phone';
                }

                if ($reasons !== []) {
                    $pairs[] = ['a' => $a, 'b' => $b, 'reasons' => $reasons];
                }
            }
        }

        return $pairs;
    }
}
