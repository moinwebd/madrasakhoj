<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A representative's proposed replacement image. The converted
 * WebP lives under covers/pending/ (or logos/pending/) until the
 * admin approves it — only then does it replace the live cover
 * (or logo). 'kind' is 'cover' or 'logo'; both share this table,
 * the queued compression and the admin review page.
 */
class CoverRequest extends Model
{
    protected $fillable = [
        'madrasah_id', 'user_id', 'path', 'kind', 'width', 'height', 'status',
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

    public function scopeOfKind($query, string $kind)
    {
        return $query->where('kind', $kind);
    }

    /** 'কভার ছবি' or 'লোগো' — what this request would replace. */
    public function kindLabel(): string
    {
        return $this->kind === 'logo'
            ? __('ui.admin.image_kind_logo')
            : __('ui.admin.image_kind_cover');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => __('ui.status.approved'),
            'rejected' => __('ui.status.rejected'),
            default => __('ui.status.pending'),
        };
    }

    /** Public URL of the pending cover preview, or null if missing.
     *  Relative — see Madrasah::coverImageUrl() for why (APP_URL in
     *  .env must not decide whether an image loads). */
    public function previewUrl(): ?string
    {
        if (! $this->path || ! Storage::disk('public')->exists($this->path)) {
            return null;
        }

        return '/storage/'.$this->path;
    }
}
