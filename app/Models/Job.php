<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Job extends Model
{
    /** Backed by the `madrasah_jobs` table (Laravel's queue owns `jobs`). */
    protected $table = 'madrasah_jobs';

    protected $fillable = [
        'title', 'madrasah_id', 'type', 'district_id',
        'salary_min', 'salary_max', 'deadline', 'description',
        'contact', 'status',
    ];

    protected $casts = [
        'deadline' => 'date',
    ];

    public function madrasah(): BelongsTo
    {
        return $this->belongsTo(Madrasah::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
}
