<?php

namespace App\Models;

use App\Support\Bengali;
use App\Support\Numbers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Upazila extends Model
{
    protected $fillable = ['district_id', 'name_en', 'name_bn', 'slug'];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function madrasahs(): HasMany
    {
        return $this->hasMany(Madrasah::class);
    }

    public function unions(): HasMany
    {
        return $this->hasMany(Union::class);
    }

    /** The name in the current locale (stored name_en / name_bn). */
    public function displayName(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name_bn;
    }

    /** "ফুলবাড়িয়ার মাদ্রাসা" / "Madrasahs in Fulbaria". */
    public function madrasahsLabel(): string
    {
        if (app()->getLocale() === 'en') {
            return 'Madrasahs in '.$this->name_en;
        }

        return Bengali::genitive($this->name_bn).' মাদ্রাসা';
    }

    /** Possessive form, e.g. হাটহাজারী → হাটহাজারীর. */
    public function genitiveName(): string
    {
        return Bengali::genitive($this->name_bn);
    }

    public function seoTitle(): string
    {
        return $this->madrasahsLabel().' | MadrasaKhoj';
    }

    public function seoDescription(int $count = 0): string
    {
        if (app()->getLocale() === 'en') {
            $base = $count > 0
                ? Numbers::format($count).' verified madrasahs in '.$this->name_en.' Upazila'
                : 'Verified list of madrasahs in '.$this->name_en.' Upazila';

            return $base.', '.$this->district->name_en.' District — with address, phone, type and admission info. Find madrasahs in '.$this->name_en.' Upazila, '.$this->district->name_en.' District.';
        }

        if ($count > 0) {
            return $this->genitiveName().' '.Bengali::digits($count).'টি যাচাই করা মাদ্রাসা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ। '.$this->district->name_bn.' জেলার '.$this->name_bn.' উপজেলার মাদ্রাসা খুঁজুন।';
        }

        return $this->genitiveName().' যাচাই করা মাদ্রাসার তালিকা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ। '.$this->district->name_bn.' জেলার '.$this->name_bn.' উপজেলার মাদ্রাসা খুঁজুন।';
    }
}
