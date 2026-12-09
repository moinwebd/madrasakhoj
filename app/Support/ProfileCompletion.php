<?php

namespace App\Support;

use App\Models\Madrasah;

/**
 * Profile completion indicator (Phase 2 portal). 14 items, one point
 * each — the same fields a guardian looks for. A missing item is
 * listed by its Bengali label so the representative knows exactly
 * what to fill in (via an update request — never a direct edit).
 */
class ProfileCompletion
{
    /** [field => Bengali label]. */
    public const ITEMS = [
        'name' => 'নাম',
        'address' => 'ঠিকানা',
        'phone' => 'ফোন',
        'email' => 'ইমেইল',
        'website' => 'ওয়েবসাইট',
        'founded_year' => 'প্রতিষ্ঠার সাল',
        'type' => 'ধরন',
        'gender' => 'লিঙ্গ (ছেলে/মেয়ে)',
        'level' => 'স্তর',
        'departments' => 'বিভাগসমূহ',
        'facilities' => 'সুবিধা',
        'boards' => 'শিক্ষা বোর্ড',
        'cover_image_path' => 'কভার ছবি',
        'admission_info' => 'ভর্তির তথ্য',
    ];

    /**
     * @return array{percent: int, filled: list<string>, missing: list<string>}
     */
    public static function for(Madrasah $madrasah): array
    {
        $filled = [];
        $missing = [];

        foreach (self::ITEMS as $field => $label) {
            if (self::isFilled($madrasah, $field)) {
                $filled[] = $field;
            } else {
                // Label in the current locale.
                $missing[] = __('ui.fields.'.$field);
            }
        }

        $total = count(self::ITEMS);

        return [
            'percent' => (int) round(count($filled) / $total * 100),
            'filled' => $filled,
            'missing' => $missing,
        ];
    }

    protected static function isFilled(Madrasah $madrasah, string $field): bool
    {
        if ($field === 'name') {
            return filled($madrasah->name_bn ?? $madrasah->name);
        }

        $value = $madrasah->{$field};

        return filled($value);
    }
}
