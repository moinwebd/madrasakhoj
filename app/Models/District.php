<?php

namespace App\Models;

use App\Support\Bengali;
use App\Support\Numbers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    protected $fillable = ['division_id', 'name_en', 'name_bn', 'slug'];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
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

    /** "ময়মনসিংহের মাদ্রাসা" / "Madrasahs in Mymensingh". */
    public function madrasahsLabel(): string
    {
        if (app()->getLocale() === 'en') {
            return 'Madrasahs in '.$this->name_en;
        }

        return Bengali::genitive($this->name_bn).' মাদ্রাসা';
    }

    public function upazilas(): HasMany
    {
        return $this->hasMany(Upazila::class);
    }

    /** Possessive form, e.g. ময়মনসিংহ → ময়মনসিংহের. */
    public function genitiveName(): string
    {
        return Bengali::genitive($this->name_bn);
    }

    /** e.g. "ময়মনসিংহের মাদ্রাসা | MadrasaKhoj" / "Madrasahs in Mymensingh | MadrasaKhoj". */
    public function seoTitle(): string
    {
        return $this->madrasahsLabel().' | MadrasaKhoj';
    }

    public function seoDescription(int $count = 0): string
    {
        if (app()->getLocale() === 'en') {
            $base = $count > 0
                ? Numbers::format($count).' verified madrasahs in '.$this->name_en.' District'
                : 'Verified list of madrasahs in '.$this->name_en.' District';

            return $base.' — with address, phone, type and admission info. Find madrasahs in '.$this->name_en.' District, '.$this->division->displayName().' Division.';
        }

        if ($count > 0) {
            return $this->genitiveName().' '.Bengali::digits($count).'টি যাচাই করা মাদ্রাসা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ। '.$this->division->name_bn.' বিভাগের '.$this->name_bn.' জেলার মাদ্রাসা খুঁজুন।';
        }

        return $this->genitiveName().' যাচাই করা মাদ্রাসার তালিকা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ। '.$this->division->name_bn.' বিভাগের '.$this->name_bn.' জেলার মাদ্রাসা খুঁজুন।';
    }
}
