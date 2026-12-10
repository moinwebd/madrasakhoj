<?php

namespace App\Support;

use App\Models\Madrasah;

/**
 * Fields a representative may propose changing (Phase 2). Identity
 * fields — name, slug, type, district, upazila, division, EIIN —
 * are NOT here: only the admin changes those. Every change goes
 * through an update request and admin approval; nothing here is
 * applied directly.
 */
class UpdateRequestFields
{
    /** Fields a rep may propose, in form order. */
    public const EDITABLE = [
        'phone', 'email', 'website', 'address',
        'founded_year', 'muhtamim', 'teachers_count', 'students_count',
        'description', 'departments', 'facilities', 'boards',
        'admission_open', 'admission_info', 'gender', 'level', 'residential',
        // Map coordinates: a rep may propose them, but they only apply
        // after admin approval — same as every other field here.
        'latitude', 'longitude',
    ];

    /** Bengali labels, also used in the admin approval view. */
    public const LABELS = [
        'phone' => 'ফোন',
        'email' => 'ইমেইল',
        'website' => 'ওয়েবসাইট',
        'address' => 'ঠিকানা',
        'founded_year' => 'প্রতিষ্ঠার সাল',
        'muhtamim' => 'মুহতামিম / প্রধান',
        'teachers_count' => 'শিক্ষক সংখ্যা',
        'students_count' => 'ছাত্র সংখ্যা',
        'description' => 'বিবরণ',
        'departments' => 'বিভাগসমূহ',
        'facilities' => 'সুবিধা',
        'boards' => 'শিক্ষা বোর্ড',
        'admission_open' => 'ভর্তি চলছে',
        'admission_info' => 'ভর্তির তথ্য',
        'gender' => 'লিঙ্গ (ছেলে/মেয়ে)',
        'level' => 'স্তর',
        'residential' => 'আবাসিক',
        'latitude' => 'অক্ষাংশ',
        'longitude' => 'দ্রাঘিমাংশ',
    ];

    /** Label for a field in the current locale. */
    public static function label(string $field): string
    {
        return __('ui.fields.'.$field);
    }

    /**
     * THE shared rule set for every editable field — used by the rep
     * update-request form AND by the admin madrasah edit (see
     * MadrasahManagementController::update), and re-checked at
     * update-request approval time. One limit per field: a value the
     * rep path accepts must never brick a later admin edit (or an
     * approval). Change a limit here, never in one controller only.
     */
    public static function rules(): array
    {
        $year = (int) date('Y');

        return [
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'founded_year' => ['nullable', 'integer', 'min:1700', 'max:'.$year],
            'muhtamim' => ['nullable', 'string', 'max:255'],
            'teachers_count' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'students_count' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'departments' => ['nullable', 'string', 'max:5000'],
            'facilities' => ['nullable', 'string', 'max:5000'],
            'boards' => ['nullable', 'string', 'max:5000'],
            'admission_open' => ['boolean'],
            'admission_info' => ['nullable', 'string', 'max:5000'],
            'gender' => ['nullable', 'in:'.implode(',', array_keys(Madrasah::GENDERS))],
            'level' => ['nullable', 'in:'.implode(',', array_keys(Madrasah::LEVELS))],
            'residential' => ['boolean'],
            // Coordinates: a pin needs both, so the controller also
            // rejects a half-filled pair (see diff() note below).
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * Normalize validated input and return only the fields whose
     * value actually differs from the live madrasah. Only fields
     * PRESENT in the input are considered — a missing field is never
     * treated as "clear this field" (a partial post must not wipe
     * data). Empty strings become null (clearing a field is allowed
     * — unknown stays empty, never invented).
     */
    public static function diff(Madrasah $madrasah, array $input): array
    {
        $changes = [];

        foreach (self::EDITABLE as $field) {
            if (! array_key_exists($field, $input)) {
                continue;
            }

            $new = self::normalize($field, $input[$field]);
            $old = self::normalize($field, $madrasah->{$field});

            if ($new !== $old) {
                $changes[$field] = $new;
            }
        }

        return $changes;
    }

    protected static function normalize(string $field, mixed $value): mixed
    {
        if (in_array($field, ['admission_open', 'residential'], true)) {
            return (bool) $value;
        }

        if (in_array($field, ['founded_year', 'teachers_count', 'students_count'], true)) {
            return $value === null || $value === '' ? null : (int) $value;
        }

        if (in_array($field, ['latitude', 'longitude'], true)) {
            return $value === null || $value === '' ? null : (float) $value;
        }

        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
