<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submission extends Model
{
    public const KINDS = [
        'new_madrasah' => 'নতুন মাদ্রাসা জমা',
        'claim' => 'প্রোফাইল দাবি',
    ];

    public const STATUSES = [
        'pending' => 'অপেক্ষমাণ',
        'approved' => 'অনুমোদিত',
        'rejected' => 'বাতিল',
    ];

    protected $fillable = [
        'kind', 'status', 'user_id',
        'name', 'name_bn', 'type', 'district_id', 'upazila_id', 'union_id', 'village_id',
        'address', 'phone', 'email', 'website', 'founded_year',
        'level', 'gender', 'residential', 'muhtamim', 'description', 'board',
        'madrasah_id', 'claimant_name', 'claimant_phone', 'claimant_email',
        'relation', 'message',
        'admin_notes', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'residential' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    /** The account that registered this submission (null for anonymous /joma submissions). */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
    }

    public function union(): BelongsTo
    {
        return $this->belongsTo(Union::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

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

    public function kindLabel(): string
    {
        return __('ui.status.kind_'.$this->kind);
    }

    public function statusLabel(): string
    {
        return __('ui.status.'.$this->status);
    }

    /** Signed 30-day link for an approved guest claim. */
    public function claimAcceptUrl(): ?string
    {
        if ($this->kind !== 'claim' || $this->status !== 'approved' || $this->user_id) {
            return null;
        }
        return \Illuminate\Support\Facades\URL::temporarySignedRoute('claims.accept', now()->addDays(30), ['submission' => $this->id]);
    }
}
