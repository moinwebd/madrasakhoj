<?php

namespace App\Support;

use App\Models\Madrasah;
use Illuminate\Support\Str;

/**
 * The ONE slug generator for madrasahs. Slug generation used to be
 * duplicated in CsvImport and SubmissionReview with different
 * fallbacks — both now call this. Given a name (or null), it slugs
 * it, falls back when the slug would be empty, and appends -2, -3…
 * until the slug is unique among madrasahs.
 */
class UniqueSlug
{
    public static function make(?string $text, string $fallback = 'madrasah'): string
    {
        $slug = Str::slug($text ?: $fallback);
        if ($slug === '') {
            $slug = $fallback;
        }

        $base = $slug;
        $i = 2;
        while (Madrasah::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
