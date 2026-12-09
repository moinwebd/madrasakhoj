<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A representative's proposed profile changes (JSON: field => new
 * value). The live profile is NEVER changed by this record itself —
 * only an admin approval applies the changes.
 */
class MadrasahUpdateRequest extends Model
{
    protected $fillable = [
        'madrasah_id', 'user_id', 'changes', 'status',
        'admin_notes', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'changes' => 'array',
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
