<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    /** Backed by the `madrasah_jobs` table (Laravel's queue owns `jobs`). */
    protected $table = 'madrasah_jobs';

    protected $fillable = [
        'title', 'madrasah_id', 'type', 'category', 'vacancies', 'district_id',
        'salary_min', 'salary_max', 'deadline', 'description',
        'qualification', 'gender_requirement',
        'contact', 'status', 'admin_notes', 'created_by',
    ];

    protected $casts = [
        'deadline' => 'date',
    ];

    /**
     * Job categories — the structured role keys used for the /chakri
     * filter (Moin, 10 Dec 2026). Labels live in ui.job_categories.
     * Each madrasah type offers its own titles (see
     * CATEGORIES_BY_TYPE); the common ones are offered to every type.
     */
    public const CATEGORIES = [
        // Qawmi titles
        'muhtamim', 'naib_muhtamim', 'shaykhul_hadith', 'muhaddis', 'mufti',
        'mudarris', 'hifz_teacher', 'nurani_teacher',
        // Alia titles
        'principal', 'vice_principal', 'superintendent', 'assistant_superintendent',
        'lecturer', 'assistant_teacher',
        // Common to all types
        'cook', 'caretaker', 'accountant', 'office_assistant', 'guard', 'aya', 'other',
    ];

    /** Offered to every madrasah type, after its own titles. */
    public const COMMON_CATEGORIES = [
        'cook', 'caretaker', 'accountant', 'office_assistant', 'guard', 'aya', 'other',
    ];

    /** Type-specific titles (madrasah type => category keys). */
    public const CATEGORIES_BY_TYPE = [
        'alia' => ['principal', 'vice_principal', 'superintendent', 'assistant_superintendent', 'lecturer', 'assistant_teacher'],
        'qawmi' => ['muhtamim', 'naib_muhtamim', 'shaykhul_hadith', 'muhaddis', 'mufti', 'mudarris', 'hifz_teacher', 'nurani_teacher'],
        'nurani' => ['nurani_teacher', 'hifz_teacher', 'assistant_teacher'],
        'hifz' => ['hifz_teacher', 'assistant_teacher'],
        'kindergarten' => ['assistant_teacher'],
        'ebtedayee' => ['assistant_teacher'],
    ];

    public const GENDER_REQUIREMENTS = ['male', 'female', 'any'];

    /** Categories offered in the rep form for a madrasah of this type. */
    public static function categoriesForType(string $type): array
    {
        return array_merge(self::CATEGORIES_BY_TYPE[$type] ?? [], self::COMMON_CATEGORIES);
    }

    public static function categoryLabelFor(string $key): string
    {
        return __('ui.job_categories.'.$key);
    }

    /** Bengali/English label of this job's category, or null when unset. */
    public function categoryLabel(): ?string
    {
        return $this->category ? self::categoryLabelFor($this->category) : null;
    }

    /** Bengali/English label of the gender requirement, or null when unset. */
    public function genderRequirementLabel(): ?string
    {
        return $this->gender_requirement ? __('ui.job_genders.'.$this->gender_requirement) : null;
    }

    public function madrasah(): BelongsTo
    {
        return $this->belongsTo(Madrasah::class);
    }

    /** The representative (or admin) who filed the job, if recorded. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Publicly visible jobs: approved AND not past the deadline.
     * A job with no deadline never expires. Expired jobs stay in
     * the database (and in the admin/rep views) — they only leave
     * the public listing, detail page, profile list and sitemap.
     */
    public function scopeLive($query)
    {
        return $query->where('status', 'approved')
            ->where(fn ($w) => $w->whereNull('deadline')->orWhereDate('deadline', '>=', now()->toDateString()));
    }

    /** Deadline within the next 7 days (today included) — "closing soon". */
    public function isDeadlineSoon(): bool
    {
        if ($this->deadline === null) {
            return false;
        }

        // Carbon 3's diffInDays() is signed by default, so the
        // absolute flag is required; the deadline is a date at
        // midnight, so compare against the start of today.
        $today = now()->startOfDay();

        return $this->deadline->greaterThanOrEqualTo($today)
            && $this->deadline->diffInDays($today, true) <= 7;
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'job_id');
    }
}
