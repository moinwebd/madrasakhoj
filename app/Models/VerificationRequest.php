<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A representative's request to verify their madrasah. It appears in
 * the admin verification center and is resolved when the admin
 * verifies the madrasah (approved) or rejects the request.
 */
class VerificationRequest extends Model
{
    protected $fillable = [
        'madrasah_id', 'user_id', 'status', 'notes',
        'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function madrasah(): BelongsTo
    {
        return $this->belongsTo(Madrasah::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => __('ui.status.approved'),
            'rejected' => __('ui.status.rejected'),
            default => __('ui.status.pending'),
        };
    }
}
