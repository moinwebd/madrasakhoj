<?php

namespace App\Support;

/**
 * Small helpers for Bengali text used in SEO titles and descriptions.
 *
 * genitive() turns a place name into its possessive form, e.g.
 * ময়মনসিংহ → ময়মনসিংহের, ঢাকা → ঢাকার, রাজশাহী → রাজশাহীর,
 * ঠাকুরগাঁও → ঠাকুরগাঁওয়ের. Rule: a name ending in a vowel sound
 * takes র (দ্বিস্বর / diphthong endings take য়ের), a name ending
 * in a consonant takes ের.
 */
class Bengali
{
    /** Bengali digits ০-৯. */
    public static function digits(int|string $number): string
    {
        return strtr((string) $number, [
            '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
            '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
        ]);
    }

    public static function genitive(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return $name;
        }

        $last = mb_substr($name, -1);

        // Diphthong endings (আই, আও, ও, ঔ) take য়ের.
        if (in_array($last, ['ই', 'ো', 'ৌ', 'ও', 'ঔ', 'য়'], true)) {
            return $name.'য়ের';
        }

        // Vowel endings take র.
        if (in_array($last, ['া', 'ি', 'ী', 'ু', 'ূ', 'ৃ', 'ে', 'ৈ', 'অ', 'আ', 'ঈ', 'উ', 'ঊ', 'ঋ', 'এ', 'ঐ', 'ঁ'], true)) {
            return $name.'র';
        }

        // Consonant endings (incl. ং, ঃ) take ের.
        return $name.'ের';
    }
}
