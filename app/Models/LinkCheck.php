<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinkCheck extends Model
{
    public const STATUSES = [
        'ok' => 'ঠিক আছে',
        'broken' => 'ভাঙা লিংক',
        'unreachable' => 'খোলা যাচ্ছে না',
    ];

    protected $fillable = [
        'madrasah_id', 'url', 'status', 'http_status', 'error', 'checked_at',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
    ];

    public function madrasah(): BelongsTo
    {
        return $this->belongsTo(Madrasah::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
