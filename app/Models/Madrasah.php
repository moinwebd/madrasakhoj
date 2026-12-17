<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Madrasah extends Model
{
    /**
     * Types (Moin, 9 Dec 2026 12:33): all six — alia, qawmi, nurani,
     * hifz, kindergarten, ebtedayee.
     */
    public const TYPES = [
        'alia' => 'আলিয়া',
        'qawmi' => 'কওমি',
        'salafi' => 'সালাফী',
        'nurani' => 'নূরানী',
        'hifz' => 'হিফজ',
        'kindergarten' => 'কিন্ডারগার্টেন',
        'ebtedayee' => 'এবতেদায়ী',
    ];

    public const GENDERS = [
        'boys' => 'ছেলে',
        'girls' => 'মেয়ে',
        'both' => 'ছেলে ও মেয়ে',
    ];

    /** Levels offered (highest level stored for MVP). */
    public const LEVELS = [
        'nurani' => 'নূরানী',
        'ebtedayee' => 'এবতেদায়ী',
        'hifz' => 'হিফজ',
        'dakhil' => 'দাখিল',
        'alim' => 'আলিম',
        'fazil' => 'ফাজিল',
        'kamil' => 'কামিল',
        'dawra' => 'দাওরা (স্নাতকোত্তর সমমান)',
    ];

    /**
     * Boards a submitter can pick on /joma and /nibondhon. The stored
     * value is the Bengali board name itself, matching the values the
     * board-list imports already wrote, so the board menu/filter and
     * these submissions share one vocabulary. 'অন্যান্য' is stored as-is;
     * admin can correct it in the edit form.
     */
    public const BOARDS = [
        'বাংলাদেশ মাদ্রাসা শিক্ষা বোর্ড',
        'বেফাকুল মাদারিসিল আরাবিয়া বাংলাদেশ',
        'আযাদ দ্বীনি এদারায়ে তালীম বাংলাদেশ',
        'গওহরডাঙ্গা বোর্ড',
        'আঞ্জুমানে ইত্তেহাদুল মাদারিস বাংলাদেশ',
        'তানযীমুল মাদারিসিদ দ্বীনিয়া বাংলাদেশ',
        'জাতীয় দ্বীনি মাদরাসা শিক্ষা বোর্ড বাংলাদেশ',
        'কওমী মাদরাসা বোর্ড হবিগঞ্জ',
        'হাদীছ ফাউন্ডেশন শিক্ষা বোর্ড',
        'অন্যান্য',
    ];

    /**
     * Public board landing pages (/board/{slug}) — slug => board name.
     * Only real boards; 'অন্যান্য' has no page.
     */
    public const BOARD_SLUGS = [
        'alia' => 'বাংলাদেশ মাদ্রাসা শিক্ষা বোর্ড',
        'befaq' => 'বেফাকুল মাদারিসিল আরাবিয়া বাংলাদেশ',
        'azad-deeni' => 'আযাদ দ্বীনি এদারায়ে তালীম বাংলাদেশ',
        'gawhardanga' => 'গওহরডাঙ্গা বোর্ড',
        'ittehad' => 'আঞ্জুমানে ইত্তেহাদুল মাদারিস বাংলাদেশ',
        'tanzim' => 'তানযীমুল মাদারিসিদ দ্বীনিয়া বাংলাদেশ',
        'jatiya-deeni' => 'জাতীয় দ্বীনি মাদরাসা শিক্ষা বোর্ড বাংলাদেশ',
        'habiganj' => 'কওমী মাদরাসা বোর্ড হবিগঞ্জ',
        'hadith-foundation' => 'হাদীছ ফাউন্ডেশন শিক্ষা বোর্ড',
    ];

    public static function boardSlug(?string $board): ?string
    {
        $slug = array_search($board, self::BOARD_SLUGS, true);

        return $slug === false ? null : $slug;
    }

    protected $fillable = [
        'name', 'name_bn', 'slug', 'type', 'gender', 'level',
        'residential', 'admission_open', 'address',
        'district_id', 'upazila_id', 'union_id', 'village_id', 'division_id', 'phone', 'email', 'website',
        'founded_year', 'muhtamim', 'teachers_count', 'students_count',
        'description', 'departments', 'facilities', 'boards',
        'admission_info', 'views_count',
        'latitude', 'longitude', 'coordinates_source',
        'cover_image_path', 'cover_image_width', 'cover_image_height',
        'logo_image_path', 'logo_image_width', 'logo_image_height',
        'verified', 'eiin', 'elhaqi_number', 'board', 'source', 'last_verified_at',
        'data_notes',
    ];

    protected $casts = [
        'residential' => 'boolean',
        'admission_open' => 'boolean',
        'verified' => 'boolean',
        'last_verified_at' => 'date',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    /** True only when BOTH coordinates are set — a pin needs both. */
    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * Google Maps directions link (no API key needed — the
     * google.com/maps/dir/?api=1 form works without one).
     * Null when there are no verified coordinates.
     */
    public function directionsUrl(): ?string
    {
        if (! $this->hasCoordinates()) {
            return null;
        }

        return 'https://www.google.com/maps/dir/?api=1&destination='.$this->latitude.','.$this->longitude;
    }

    /** One map marker: position + display name + profile link + the
     *  type/place line shown in the marker popup. Only verified
     *  coordinates ever reach the map — no marker without them. */
    public function mapMarker(): ?array
    {
        if (! $this->hasCoordinates()) {
            return null;
        }

        return [
            'lat' => $this->latitude,
            'lng' => $this->longitude,
            'name' => $this->displayName(),
            'url' => url('/madrasahs/'.$this->slug),
            'type' => $this->typeLabel(),
            'place' => $this->district?->displayName(),
            // Gold pin for premium madrasahs (free add-on with any
            // active premium placement).
            'premium' => $this->isPremium(),
        ];
    }

    /** Premium listing requests for this madrasah (any status). */
    public function premiumRequests(): HasMany
    {
        return $this->hasMany(PremiumRequest::class)->orderByDesc('created_at');
    }

    /**
     * Currently active (approved + unexpired + on an ACTIVE plan)
     * premium requests. The plan check is part of the definition:
     * deactivating a plan ends the premium badge / gold pin at once
     * (see isPremium()). This is the single "currently premium"
     * definition — Premium::activeFor() applies the same rule.
     */
    public function activePremiumRequests(): HasMany
    {
        return $this->hasMany(PremiumRequest::class)
            ->where('status', 'approved')
            ->where('expires_at', '>', now())
            ->whereHas('plan', fn ($q) => $q->where('is_active', true));
    }

    /** True when the madrasah has any active premium placement. */
    public function isPremium(): bool
    {
        if ($this->relationLoaded('activePremiumRequests')) {
            return $this->activePremiumRequests->isNotEmpty();
        }

        return $this->activePremiumRequests()->exists();
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
    }

    public function union(): BelongsTo
    {
        return $this->belongsTo(Union::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class);
    }

    /** Representative ↔ admin chat thread for this madrasah. */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at')->orderBy('id');
    }

    /** Claim requests ("এই প্রোফাইলটি আমার") for this madrasah. */
    public function claims(): HasMany
    {
        return $this->hasMany(Submission::class)->where('kind', 'claim');
    }

    /** All reviews for this madrasah (any status). */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Only admin-approved reviews — the only ones shown publicly. */
    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 'approved');
    }

    /** Verification history (Phase 3, admin-only). */
    public function verificationHistories(): HasMany
    {
        return $this->hasMany(VerificationHistory::class)->orderByDesc('created_at');
    }

    /** Latest broken-link check result (Phase 3, admin-only). */
    public function linkCheck(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(LinkCheck::class);
    }

    /** Representative links (Phase 2 portal). */
    public function representatives(): HasMany
    {
        return $this->hasMany(MadrasahRepresentative::class);
    }

    public function approvedRepresentatives(): HasMany
    {
        return $this->hasMany(MadrasahRepresentative::class)->where('status', 'approved');
    }

    /** Profile update requests from representatives. */
    public function updateRequests(): HasMany
    {
        return $this->hasMany(MadrasahUpdateRequest::class)->orderByDesc('created_at');
    }

    /** Pending cover-photo requests from representatives. */
    public function coverRequests(): HasMany
    {
        return $this->hasMany(CoverRequest::class)->orderByDesc('created_at');
    }

    /** Verification requests from representatives. */
    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class)->orderByDesc('created_at');
    }

    /** Contact-click log (phone / email / website). */
    public function contactClicks(): HasMany
    {
        return $this->hasMany(ContactClick::class);
    }

    /** Click totals by channel, e.g. ['phone' => 3, 'email' => 1]. */
    public function contactClickCounts(): array
    {
        $counts = ['phone' => 0, 'email' => 0, 'website' => 0];
        foreach ($this->contactClicks()->selectRaw('channel, count(*) as total')->groupBy('channel')->get() as $row) {
            $counts[$row->channel] = (int) $row->total;
        }

        return $counts;
    }

    /**
     * Average rating (1-5) over APPROVED reviews only. Returns null when
     * there is no approved review — the profile then shows no rating at
     * all, never a made-up number. When the approvedReviews relation
     * is already loaded (profile page), the collection is reused
     * instead of running a second AVG query.
     */
    public function averageRating(): ?float
    {
        if ($this->relationLoaded('approvedReviews')) {
            if ($this->approvedReviews->isEmpty()) {
                return null;
            }

            return round((float) $this->approvedReviews->avg('rating'), 1);
        }

        $avg = $this->approvedReviews()->avg('rating');

        return $avg === null ? null : round((float) $avg, 1);
    }

    public function approvedReviewsCount(): int
    {
        if ($this->relationLoaded('approvedReviews')) {
            return $this->approvedReviews->count();
        }

        return $this->approvedReviews()->count();
    }

    /**
     * URL of the single cover photo, or null when there is none. The
     * path is relative to the public disk; a missing file is treated
     * as no cover (never a broken image or placeholder).
     *
     * Relative on purpose (Moin, 11 Dec 2026 — "upload korar por
     * image dekha jayna"): the image must load on whatever host/port
     * the site is opened from — localhost, 127.0.0.1:8000, or the live
     * domain — even when APP_URL in .env says something else (or a
     * stale config cache still holds the old one). The old absolute
     * URL was built from APP_URL, so a wrong APP_URL broke every
     * cover/logo image while the pages themselves loaded fine.
     * Absolute URLs are only needed for OG/JSON-LD, and those callers
     * wrap this in url().
     */
    public function coverImageUrl(): ?string
    {
        if (! $this->cover_image_path) {
            return null;
        }

        if (! Storage::disk('public')->exists($this->cover_image_path)) {
            return null;
        }

        return '/storage/'.$this->cover_image_path;
    }

    /**
     * URL of the madrasah's own logo, or null when there is none. A
     * missing file is treated as no logo (never a broken image) —
     * the profile then shows the default icon instead. Relative for
     * the same APP_URL reason as coverImageUrl() above.
     */
    public function logoImageUrl(): ?string
    {
        if (! $this->logo_image_path) {
            return null;
        }

        if (! Storage::disk('public')->exists($this->logo_image_path)) {
            return null;
        }

        return '/storage/'.$this->logo_image_path;
    }

    /** The name shown in the current locale (English name in en). */
    public function displayName(): string
    {
        return app()->getLocale() === 'en' ? $this->name : ($this->name_bn ?: $this->name);
    }

    /** The other name (secondary), used under the primary name. */
    public function secondaryName(): ?string
    {
        return app()->getLocale() === 'en' ? $this->name_bn : null;
    }

    public function typeLabel(): string
    {
        return __('ui.types.'.$this->type);
    }

    public function genderLabel(): ?string
    {
        return $this->gender ? __('ui.genders.'.$this->gender) : null;
    }

    public function levelLabel(): ?string
    {
        return $this->level ? __('ui.levels.'.$this->level) : null;
    }
}
