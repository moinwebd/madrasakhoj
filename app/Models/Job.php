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
        'title', 'madrasah_id', 'type', 'vacancies', 'district_id',
        'salary_min', 'salary_max', 'deadline', 'description',
        'contact', 'status', 'created_by',
    ];

    protected $casts = [
        'deadline' => 'date',
    ];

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

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'job_id');
    }
}
