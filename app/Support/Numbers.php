<?php

namespace App\Support;

/**
 * Locale-aware number formatting.
 *
 * Bengali locale: Western digits become Bengali digits (৩, ৪.০), so
 * existing Bengali pages render exactly as before. English locale:
 * plain Western digits (3, 4.0). Use this instead of Bengali::digits()
 * for any number shown in the UI.
 */
class Numbers
{
    /** Format a number (or numeric string) for the current locale. */
    public static function format(int|float|string $number): string
    {
        if (app()->getLocale() === 'en') {
            return (string) $number;
        }

        return Bengali::digits($number);
    }

    /**
     * A count with the Bengali classifier, e.g. "৫টি" in Bengali and
     * just "5" in English (English uses the word, e.g. "5 madrasahs",
     * via trans_choice instead of a suffix).
     */
    public static function count(int $number): string
    {
        if (app()->getLocale() === 'en') {
            return (string) $number;
        }

        return Bengali::digits($number).'টি';
    }
}
