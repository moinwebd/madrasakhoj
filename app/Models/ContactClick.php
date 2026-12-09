<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One counted click on a profile's phone / email / website link. */
class ContactClick extends Model
{
    public const CHANNELS = [
        'phone' => 'ফোন',
        'email' => 'ইমেইল',
        'website' => 'ওয়েবসাইট',
    ];

    protected $fillable = ['madrasah_id', 'channel'];

    public function madrasah(): BelongsTo
    {
        return $this->belongsTo(Madrasah::class);
    }

    public function channelLabel(): string
    {
        return self::CHANNELS[$this->channel] ?? $this->channel;
    }
}
