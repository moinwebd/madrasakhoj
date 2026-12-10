<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A premium listing plan (advertising). One row per placement.
 * Prices / durations / slot limits live here so the admin can change
 * them from the dashboard without touching code.
 */
class PremiumPlan extends Model
{
    public const PLACEMENTS = [
        'homepage' => 'হোমপেজ ফিচার্ড',
        'listing' => 'তালিকার উপরে',
        'district' => 'জেলা / উপজেলা / শহর পেজের উপরে',
        'map' => 'ম্যাপে সোনালি পিন (অ্যাড-অন)',
    ];

    /** Placements a representative may request. The map pin is a
     *  free add-on (price ৳0): it needs no bKash/Nagad payment —
     *  admin approval alone grants the gold pin for its duration. */
    public const REQUESTABLE_PLACEMENTS = ['homepage', 'listing', 'district', 'map'];

    protected $fillable = [
        'placement', 'name', 'price_bdt', 'duration_days', 'max_slots', 'is_active',
    ];

    protected $casts = [
        'price_bdt' => 'integer',
        'duration_days' => 'integer',
        'max_slots' => 'integer',
        'is_active' => 'boolean',
    ];

    public function requests(): HasMany
    {
        return $this->hasMany(PremiumRequest::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function placementLabel(): string
    {
        return self::PLACEMENTS[$this->placement] ?? $this->placement;
    }

    /** Human price, e.g. "৳২,০০০" or "ফ্রি" for the ৳0 map add-on. */
    public function priceLabel(): string
    {
        if ($this->price_bdt <= 0) {
            return __('ui.premium.free');
        }

        return '৳'.\App\Support\Numbers::format($this->price_bdt);
    }
}
