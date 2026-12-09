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
        'kind', 'status',
        'name', 'name_bn', 'type', 'district_id', 'upazila_id',
        'address', 'phone', 'email', 'website', 'founded_year',
        'level', 'gender', 'residential', 'muhtamim', 'description',
        'madrasah_id', 'claimant_name', 'claimant_phone', 'claimant_email',
        'relation', 'message',
        'admin_notes', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'residential' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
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
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
