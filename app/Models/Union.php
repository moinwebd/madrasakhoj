<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Union extends Model
{
    protected $fillable = ['upazila_id', 'name_en', 'name_bn', 'slug', 'bbs_code'];

    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
    }

    public function villages(): HasMany
    {
        return $this->hasMany(Village::class);
    }

    public function madrasahs(): HasMany
    {
        return $this->hasMany(Madrasah::class);
    }

    /** The name in the current locale (stored name_en / name_bn). */
    public function displayName(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name_bn;
    }
}
