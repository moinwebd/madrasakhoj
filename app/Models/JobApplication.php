<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    protected $fillable = [
        'job_id', 'name', 'phone', 'message', 'status',
    ];

    public function job(): BelongsTo
    {
        // Job model uses the madrasah_jobs table.
        return $this->belongsTo(Job::class, 'job_id');
    }
}
