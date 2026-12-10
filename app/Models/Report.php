<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    public const STATUSES = [
        'pending' => 'অপেক্ষমাণ',
        'resolved' => 'সমাধান হয়েছে',
        'rejected' => 'বাতিল',
    ];

    protected $fillable = [
        'madrasah_id', 'name', 'contact', 'message', 'status',
        'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function madrasah(): BelongsTo
    {
        return $this->belongsTo(Madrasah::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function statusLabel(): string
    {
        return __('ui.status.'.$this->status);
    }
}
