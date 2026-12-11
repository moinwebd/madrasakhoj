<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notice extends Model
{
    protected $fillable = [
        'madrasah_id', 'title', 'body', 'publish_date', 'status', 'admin_notes',
    ];

    protected $casts = [
        'publish_date' => 'date',
    ];

    public function madrasah(): BelongsTo
    {
        return $this->belongsTo(Madrasah::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }
}
