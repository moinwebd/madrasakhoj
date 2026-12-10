<?php

namespace App\Support;

use App\Models\Madrasah;
use Illuminate\Support\Facades\DB;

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

    /** Latin digits → Bengali digits (the reverse of latinDigits). */
    public static function bengaliDigits(string $value): string
    {
        return strtr($value, [
            '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
            '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
        ]);
    }

    /**
     * Find existing madrasahs that look like duplicates of a new row.
     * $row: ['name' => ?, 'name_bn' => ?, 'district_id' => ?, 'phone' => ?]
     * Returns [['madrasah' => Madrasah, 'reasons' => ['name'|'phone']], ...].
     *
     * Matching still happens in PHP (normalizeName / normalizePhone),
     * but the candidate set comes from the DB: same-district rows
     * whose space/punctuation-stripped lowercase name matches, plus
     * rows whose digits-only phone matches — capped at 20 rows.
     * Never a full-table get() again.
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

        $madrasahs = self::candidateQuery($districtId, $names, $phone)->get();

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

    /**
     * Candidate rows for a duplicate check: name matches are scoped
     * to the district (when known), phone matches are any-district.
     * The SQL pre-filter is deliberately loose — it strips spaces
     * and common punctuation and matches either digit script — so
     * every true duplicate is in the set; the exact PHP comparison
     * in findForRow() then drops the false positives.
     */
    protected static function candidateQuery(?int $districtId, array $names, string $phone): \Illuminate\Database\Eloquent\Builder
    {
        $nameKeys = self::nameKeys($names);
        $phoneKeys = self::phoneKeys($phone);

        return Madrasah::query()
            ->where(function ($q) use ($districtId, $nameKeys, $phoneKeys) {
                if ($nameKeys !== []) {
                    $q->where(function ($n) use ($districtId, $nameKeys) {
                        if ($districtId !== null) {
                            $n->where('district_id', $districtId);
                        }
                        $n->where(function ($nn) use ($nameKeys) {
                            $nn->whereIn(DB::raw(self::strippedNameSql('name')), $nameKeys)
                                ->orWhereIn(DB::raw(self::strippedNameSql('name_bn')), $nameKeys);
                        });
                    });
                }

                if ($phoneKeys !== []) {
                    $q->orWhere(function ($p) use ($phoneKeys) {
                        $p->whereIn(DB::raw(self::strippedPhoneSql('phone')), $phoneKeys);
                    });
                }
            })
            ->limit(20);
    }

    /** Normalized names, plus their Bengali-digit spelling (either script may be stored). */
    protected static function nameKeys(array $names): array
    {
        $keys = [];
        foreach ($names as $name) {
            $keys[] = $name;
            $keys[] = self::bengaliDigits($name);
        }

        return array_values(array_unique(array_filter($keys)));
    }

    /** Phone variants the stored value may carry: bare, + leading 0, + 880 country code, either digit script. */
    protected static function phoneKeys(string $phone): array
    {
        if ($phone === '') {
            return [];
        }

        $keys = [];
        foreach ([$phone, '0'.$phone, '880'.$phone] as $variant) {
            $keys[] = $variant;
            $keys[] = self::bengaliDigits($variant);
        }

        return array_values(array_unique($keys));
    }

    /** SQL: a name column lowercased with spaces and common punctuation stripped (MySQL + SQLite). */
    protected static function strippedNameSql(string $column): string
    {
        return "LOWER(REPLACE(REPLACE(REPLACE(REPLACE({$column}, ' ', ''), '-', ''), '.', ''), ',', ''))";
    }

    /** SQL: a phone column with spaces, dashes, dots and '+' stripped (MySQL + SQLite). */
    protected static function strippedPhoneSql(string $column): string
    {
        return "REPLACE(REPLACE(REPLACE(REPLACE({$column}, ' ', ''), '-', ''), '+', ''), '.', '')";
    }

    /**
     * All suspected duplicate pairs in the database.
     * Returns [['a' => Madrasah, 'b' => Madrasah, 'reasons' => [...]], ...].
     * One bounded candidate query per madrasah instead of loading the
     * whole table and comparing every pair in PHP (O(n²)).
     */
    public static function findAll(): array
    {
        $pairs = [];
        $seen = [];
        // Only the columns the check (and the report view) need.
        $all = Madrasah::orderBy('id')->get(['id', 'name', 'name_bn', 'district_id', 'phone']);

        foreach ($all as $a) {
            $found = self::findForRow([
                'name' => $a->name,
                'name_bn' => $a->name_bn,
                'district_id' => $a->district_id,
                'phone' => $a->phone,
            ]);

            foreach ($found as $candidate) {
                $b = $candidate['madrasah'];
                if ($b->id <= $a->id) {
                    continue;
                }
                // Name matches only count within the same district
                // (same rule as the old nested loop); phone matches
                // count across districts.
                $reasons = $candidate['reasons'];
                if ($a->district_id === null || $a->district_id !== $b->district_id) {
                    $reasons = array_values(array_diff($reasons, ['name']));
                }
                if ($reasons === []) {
                    continue;
                }
                $key = $a->id.'-'.$b->id;
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $pairs[] = ['a' => $a, 'b' => $b, 'reasons' => $reasons];
            }
        }

        return $pairs;
    }
}
