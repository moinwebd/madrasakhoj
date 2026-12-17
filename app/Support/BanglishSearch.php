<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Banglish (romanized Bengali) search — one shared helper for the
 * madrasah listing and the jobs search (Moin, 10 Dec 2026).
 *
 * Verified problem it solves (seeded data): the old search was a
 * single LIKE on the whole query, so "markazun nur" found nothing
 * (stored as "Markazun-Nur"), "qawmi"/"mohila" found nothing (type
 * and gender live in their own columns, not in the name), "madrasha"
 * found nothing (stored as "Madrasah"), and "ময়মনসিংহ" found
 * nothing (the district name is not in any madrasah's name/address).
 *
 * How it works:
 *  1. Tokenize on spaces/hyphens/punctuation; EVERY token must
 *     match somewhere (AND across tokens, OR across fields per
 *     token). "markazun nur" therefore matches "Markazun-Nur".
 *  2. Spelling variants: a token matches any of its known
 *     spellings (madrasha/madrasa/madrasah, hathazari/hathajari,
 *     ...). The map is explicit and small — no blind character
 *     replacement (e.g. "sh" vs "s" is never guessed).
 *  3. Structured keywords are detected and applied as filters,
 *     and removed from the free-text tokens: qawmi/alia/nurani/...
 *     (type), mohila/chele (gender), dawra/kamil/... (level), and
 *     for jobs, position words (muhtamim, baburchi, ...) map to a
 *     job category. "hifz" is special: it matches as (type hifz
 *     OR text contains hifz) for madrasahs and (category
 *     hifz_teacher OR title contains hifz) for jobs — because the
 *     seeded Hifz madrasah is named "Tahfijul Quran", which does
 *     not contain the word "hifz", so a plain type filter alone
 *     would be the only way to find it, while a plain text filter
 *     alone would find nothing.
 *  4. Place names in either script: a token matches a district,
 *     division or upazila by its English OR Bengali name, so
 *     "mymensingh" and "ময়মনসিংহ" both find Mymensingh madrasahs.
 *
 * Tokens never invent results: every condition is a real LIKE or
 * a real column/relation match against stored data.
 */
class BanglishSearch
{
    /** Canonical spelling => all accepted spellings (canonical first). */
    public const VARIANTS = [
        'madrasa' => ['madrasa', 'madrasha', 'madrasah', 'madrassa'],
        'hathazari' => ['hathazari', 'hathajari'],
        'millat' => ['millat', 'milat'],
        'qawmi' => ['qawmi', 'kawmi', 'qawmy', 'qaumi'],
        'jamia' => ['jamia', 'jamea', 'jamiya'],
        'islamia' => ['islamia', 'islamiya'],
        'ahmadia' => ['ahmadia', 'ahmadiya'],
        'chattogram' => ['chattogram', 'chittagong'],
        'ebtedayee' => ['ebtedayee', 'ebtedayi', 'ebtedai'],
        'mohila' => ['mohila', 'mahila'],
        'shikkhok' => ['shikkhok', 'shikkok', 'sikkhok'],
        'baburchi' => ['baburchi', 'baborchi'],
        'darowan' => ['darowan', 'darwan', 'daroan'],
        'hifz' => ['hifz', 'hafez', 'hafiz'],
        'khadim' => ['khadim', 'khadem'],
    ];

    /** Word => madrasah type key (uses Madrasah::TYPES keys). */
    public const TYPE_WORDS = [
        'qawmi' => 'qawmi', 'kawmi' => 'qawmi', 'কওমি' => 'qawmi',
        'salafi' => 'salafi', 'সালাফী' => 'salafi', 'আহলেহাদীছ' => 'salafi',
        'alia' => 'alia', 'আলিয়া' => 'alia',
        'nurani' => 'nurani', 'নূরানী' => 'nurani',
        'kindergarten' => 'kindergarten', 'কিন্ডারগার্টেন' => 'kindergarten',
        'ebtedayee' => 'ebtedayee', 'ebtedayi' => 'ebtedayee', 'ebtedai' => 'ebtedayee',
        'এবতেদায়ী' => 'ebtedayee',
    ];

    /** Word => gender key (uses Madrasah::GENDERS keys). */
    public const GENDER_WORDS = [
        'mohila' => 'girls', 'mahila' => 'girls', 'meye' => 'girls',
        'মহিলা' => 'girls', 'মেয়ে' => 'girls',
        'chele' => 'boys', 'ছেলে' => 'boys',
    ];

    /**
     * Word => level key (uses Madrasah::LEVELS keys). Deliberately
     * only the unambiguous levels: 'nurani', 'ebtedayee' and 'hifz'
     * are ALSO type keys, and the type meaning wins for them (see
     * TYPE_WORDS / HIFZ_WORDS) — a Nurani-type madrasah with no
     * level set must not be excluded by a level filter.
     */
    public const LEVEL_WORDS = [
        'dawra' => 'dawra', 'দাওরা' => 'dawra',
        'kamil' => 'kamil', 'কামিল' => 'kamil',
        'dakhil' => 'dakhil', 'দাখিল' => 'dakhil',
        'alim' => 'alim', 'আলিম' => 'alim',
        'fazil' => 'fazil', 'ফাজিল' => 'fazil',
    ];

    /** Words that mean "hifz" (handled specially — see class doc). */
    public const HIFZ_WORDS = ['hifz', 'hafez', 'hafiz', 'হিফজ'];

    /**
     * Multi-word job titles (normalized: hyphens become spaces).
     * Checked against the whole query BEFORE tokenizing, so
     * "assistant teacher" wins over the single word "teacher"
     * (which is ambiguous — see CATEGORY_WORDS note).
     */
    public const CATEGORY_PHRASES = [
        'naib muhtamim' => 'naib_muhtamim',
        'shaykhul hadith' => 'shaykhul_hadith',
        'hifz teacher' => 'hifz_teacher',
        'nurani teacher' => 'nurani_teacher',
        'assistant teacher' => 'assistant_teacher',
        'vice principal' => 'vice_principal',
        'assistant superintendent' => 'assistant_superintendent',
        'office assistant' => 'office_assistant',
        'হিফজ শিক্ষক' => 'hifz_teacher',
        'নূরানী শিক্ষক' => 'nurani_teacher',
        'সহকারী শিক্ষক' => 'assistant_teacher',
        'নায়েবে মুহতামিম' => 'naib_muhtamim',
        'শায়খুল হাদীস' => 'shaykhul_hadith',
    ];

    /**
     * Single word => job category key. Only words that map to
     * exactly ONE category (a Job::CATEGORIES key, or the Banglish
     * spelling of its Bengali label, e.g. baburchi → বাবুর্চি →
     * cook). Deliberately NOT mapped, because they are ambiguous
     * and stay as free-text tokens instead: teacher / shikkhok
     * (assistant_teacher, hifz_teacher, nurani_teacher, mudarris),
     * assistant (assistant_teacher, assistant_superintendent,
     * office_assistant), staff (no category), vice / naib (only
     * meaningful inside a phrase, see CATEGORY_PHRASES).
     */
    public const CATEGORY_WORDS = [
        'muhtamim' => 'muhtamim', 'মুহতামিম' => 'muhtamim',
        'mufti' => 'mufti', 'মুফতি' => 'mufti',
        'muhaddis' => 'muhaddis', 'মুহাদ্দিস' => 'muhaddis',
        'mudarris' => 'mudarris', 'মুদাররিস' => 'mudarris',
        'principal' => 'principal', 'অধ্যক্ষ' => 'principal',
        'superintendent' => 'superintendent', 'সুপার' => 'superintendent',
        'lecturer' => 'lecturer', 'প্রভাষক' => 'lecturer',
        'cook' => 'cook', 'baburchi' => 'cook', 'baborchi' => 'cook', 'বাবুর্চি' => 'cook',
        'caretaker' => 'caretaker', 'khadim' => 'caretaker', 'khadem' => 'caretaker', 'খাদিম' => 'caretaker',
        'accountant' => 'accountant', 'hisabrokkhok' => 'accountant', 'হিসাবরক্ষক' => 'accountant',
        'guard' => 'guard', 'darowan' => 'guard', 'darwan' => 'guard', 'দারোয়ান' => 'guard',
        'aya' => 'aya', 'আয়া' => 'aya',
    ];

    /**
     * Parse a raw search string into structured filters + free-text
     * tokens. $withCategory enables job-category detection (only
     * meaningful for the jobs search — a "muhtamim" search on the
     * madrasah listing stays a plain text token there).
     *
     * Returns ['type' => ?string, 'gender' => ?string,
     * 'level' => ?string, 'category' => ?string, 'hifz' => bool,
     * 'hifzWord' => ?string, 'tokens' => string[]]. When several
     * conflicting keywords appear, the first one wins.
     */
    public static function parse(string $search, bool $withCategory = false): array
    {
        $normalized = mb_strtolower(trim($search));
        // Hyphens/apostrophes become spaces, so "Markazun-Nur" and
        // "markazun nur" tokenize identically.
        $normalized = preg_replace('/[\-\'’‘`]+/u', ' ', $normalized) ?? '';
        $normalized = preg_replace('/\s+/u', ' ', $normalized) ?? '';

        $category = null;
        if ($withCategory) {
            foreach (self::CATEGORY_PHRASES as $phrase => $key) {
                if (str_contains($normalized, $phrase)) {
                    $category ??= $key;
                    $normalized = str_replace($phrase, ' ', $normalized);
                }
            }
        }

        // \p{M} (combining marks) MUST be included: Bengali vowel
        // signs (ি, া, ো ...) and ং/ঃ are marks, not letters — without
        // \p{M} the regex shreds "হিদায়া" into [হ, দ, য] and every
        // fragment is dropped by the length filter below, leaving no
        // tokens at all (found by JobFiltersTest).
        $tokens = preg_split('/[^\p{L}\p{M}\p{N}]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        // Single letters carry no meaning ("e" in "Madrasah-e-Alia").
        $tokens = array_values(array_filter($tokens, fn ($t) => mb_strlen($t) >= 2));

        $type = $gender = $level = null;
        $hifz = false;
        $hifzWord = null;
        $textTokens = [];

        foreach ($tokens as $token) {
            if (in_array($token, self::HIFZ_WORDS, true)) {
                $hifz = true;
                $hifzWord ??= $token;

                continue;
            }
            if ($type === null && isset(self::TYPE_WORDS[$token])) {
                $type = self::TYPE_WORDS[$token];

                continue;
            }
            if ($gender === null && isset(self::GENDER_WORDS[$token])) {
                $gender = self::GENDER_WORDS[$token];

                continue;
            }
            if ($level === null && isset(self::LEVEL_WORDS[$token])) {
                $level = self::LEVEL_WORDS[$token];

                continue;
            }
            if ($withCategory && $category === null && isset(self::CATEGORY_WORDS[$token])) {
                $category = self::CATEGORY_WORDS[$token];

                continue;
            }
            $textTokens[] = $token;
        }

        return [
            'type' => $type,
            'gender' => $gender,
            'level' => $level,
            'category' => $category,
            'hifz' => $hifz,
            'hifzWord' => $hifzWord,
            'tokens' => $textTokens,
        ];
    }

    /** All accepted spellings of a token (canonical first). */
    public static function variantsFor(string $token): array
    {
        static $reverse = null;
        if ($reverse === null) {
            $reverse = [];
            foreach (self::VARIANTS as $canonical => $variants) {
                foreach ($variants as $variant) {
                    $reverse[$variant] = $canonical;
                }
            }
        }

        $canonical = $reverse[$token] ?? $token;

        return self::VARIANTS[$canonical] ?? [$token];
    }

    /** Apply a parsed search to the madrasah listing query. */
    public static function applyToMadrasahs(Builder $query, string $search): void
    {
        $parsed = self::parse($search);

        if ($parsed['type'] !== null) {
            $query->where('madrasahs.type', $parsed['type']);
        }
        if ($parsed['gender'] !== null) {
            $query->where('madrasahs.gender', $parsed['gender']);
        }
        if ($parsed['level'] !== null) {
            $query->where('madrasahs.level', $parsed['level']);
        }
        if ($parsed['hifz']) {
            $variants = self::variantsFor('hifz');
            $word = $parsed['hifzWord'] ?? 'hifz';
            $query->where(function ($w) use ($variants, $word) {
                $w->where('madrasahs.type', 'hifz');
                foreach ($variants as $variant) {
                    $w->orWhere('madrasahs.name', 'like', "%{$variant}%");
                }
                $w->orWhere('madrasahs.name_bn', 'like', "%{$word}%");
            });
        }
        foreach ($parsed['tokens'] as $token) {
            self::applyMadrasahToken($query, $token);
        }
    }

    /** Apply a parsed search to the jobs listing query. */
    public static function applyToJobs(Builder $query, string $search): void
    {
        $parsed = self::parse($search, true);

        if ($parsed['type'] !== null) {
            $query->whereHas('madrasah', fn ($m) => $m->where('type', $parsed['type']));
        }
        if ($parsed['gender'] !== null) {
            $query->whereHas('madrasah', fn ($m) => $m->where('gender', $parsed['gender']));
        }
        if ($parsed['level'] !== null) {
            $query->whereHas('madrasah', fn ($m) => $m->where('level', $parsed['level']));
        }
        if ($parsed['category'] !== null) {
            $query->where('madrasah_jobs.category', $parsed['category']);
        }
        if ($parsed['hifz']) {
            $variants = self::variantsFor('hifz');
            $word = $parsed['hifzWord'] ?? 'hifz';
            $query->where(function ($w) use ($variants, $word) {
                $w->whereHas('madrasah', fn ($m) => $m->where('type', 'hifz'))
                    ->orWhere('madrasah_jobs.category', 'hifz_teacher');
                foreach ($variants as $variant) {
                    $w->orWhere('madrasah_jobs.title', 'like', "%{$variant}%");
                }
                $w->orWhere('madrasah_jobs.title', 'like', "%{$word}%");
            });
        }
        foreach ($parsed['tokens'] as $token) {
            self::applyJobToken($query, $token);
        }
    }

    /**
     * One free-text token against a madrasah: it matches the name
     * (any spelling variant), the Bengali name, the address, or a
     * district / division / upazila name in either script.
     */
    protected static function applyMadrasahToken(Builder $query, string $token): void
    {
        $variants = self::variantsFor($token);

        $query->where(function ($w) use ($variants, $token) {
            foreach ($variants as $variant) {
                $w->orWhere('madrasahs.name', 'like', "%{$variant}%")
                    ->orWhere('madrasahs.address', 'like', "%{$variant}%");
            }
            $w->orWhere('madrasahs.name_bn', 'like', "%{$token}%");
            // EIIN / elhaqi number search (reps look up their own
            // madrasah by number; Bengali digits accepted too).
            $digits = strtr($token, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']);
            if (ctype_digit($digits)) {
                $w->orWhere('madrasahs.eiin', $digits)
                    ->orWhere('madrasahs.elhaqi_number', $digits);
            }
            // Befaq markaz code (e.g. M000001) lives in data_notes.
            if (preg_match('/^[mfMF]\d{6}$/', $token)) {
                $w->orWhere('madrasahs.data_notes', 'like', '%'.strtoupper($token).'%');
            }
            $w->orWhereHas('district', fn ($d) => self::placeNameWhere($d, $variants, $token));
            $w->orWhereHas('division', fn ($d) => self::placeNameWhere($d, $variants, $token));
            $w->orWhereHas('upazila', fn ($d) => self::placeNameWhere($d, $variants, $token));
        });
    }

    /**
     * One free-text token against a job: it matches the job title,
     * the madrasah's name/address, the job's district, or the
     * madrasah's district / division / upazila (either script).
     */
    protected static function applyJobToken(Builder $query, string $token): void
    {
        $variants = self::variantsFor($token);

        $query->where(function ($w) use ($variants, $token) {
            foreach ($variants as $variant) {
                $w->orWhere('madrasah_jobs.title', 'like', "%{$variant}%");
            }
            // NOTE: the madrasah conditions must be nested in their own
            // where() group — a leading orWhere here would OR against
            // the relation constraint (madrasah_id = id) and match
            // EVERY job whose madrasah merely exists.
            $w->orWhereHas('madrasah', function ($m) use ($variants, $token) {
                $m->where(function ($g) use ($variants, $token) {
                    foreach ($variants as $variant) {
                        $g->orWhere('name', 'like', "%{$variant}%")
                            ->orWhere('address', 'like', "%{$variant}%");
                    }
                    $g->orWhere('name_bn', 'like', "%{$token}%");
                    $g->orWhereHas('district', fn ($d) => self::placeNameWhere($d, $variants, $token));
                    $g->orWhereHas('division', fn ($d) => self::placeNameWhere($d, $variants, $token));
                    $g->orWhereHas('upazila', fn ($d) => self::placeNameWhere($d, $variants, $token));
                });
            });
            $w->orWhereHas('district', fn ($d) => self::placeNameWhere($d, $variants, $token));
        });
    }

    /** A place-name match: English name (any variant) or Bengali name. */
    protected static function placeNameWhere(Builder $query, array $variants, string $token): void
    {
        $query->where(function ($q) use ($variants, $token) {
            foreach ($variants as $variant) {
                $q->orWhere('name_en', 'like', "%{$variant}%");
            }
            $q->orWhere('name_bn', 'like', "%{$token}%");
        });
    }
}
