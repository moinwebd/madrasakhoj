<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A representative's proposed replacement cover photo. The converted
 * WebP lives under covers/pending/ until the admin approves it —
 * only then does it replace the live cover.
 */
class CoverRequest extends Model
{
    protected $fillable = [
        'madrasah_id', 'user_id', 'path', 'width', 'height', 'status',
        'admin_notes', 'reviewed_by', 'reviewed_at',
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

    /** Public URL of the pending cover preview, or null if missing. */
    public function previewUrl(): ?string
    {
        if (! $this->path || ! Storage::disk('public')->exists($this->path)) {
            return null;
        }

        return url(Storage::disk('public')->url($this->path));
    }
}
