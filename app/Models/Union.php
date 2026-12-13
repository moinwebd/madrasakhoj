<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\Bengali;
use App\Support\Numbers;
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

    /** "বক্তার মাদ্রাসা" / "Madrasahs in Bakta" — heading + SEO label. */
    public function madrasahsLabel(): string
    {
        if (app()->getLocale() === 'en') {
            return 'Madrasahs in '.$this->name_en.' Union';
        }

        return Bengali::genitive($this->name_bn).' মাদ্রাসা';
    }

    public function seoTitle(): string
    {
        return $this->madrasahsLabel().' | MadrasaKhoj';
    }

    public function seoDescription(int $count = 0): string
    {
        $upazila = $this->upazila;
        if (app()->getLocale() === 'en') {
            $base = $count > 0
                ? Numbers::format($count).' verified madrasahs in '.$this->name_en.' Union'
                : 'Verified list of madrasahs in '.$this->name_en.' Union';

            return $base.', '.$upazila->name_en.' Upazila, '.$upazila->district->name_en.' District — with address, phone, type and admission info.';
        }

        $base = $count > 0
            ? Numbers::format($count).'টি যাচাই করা মাদ্রাসা — '.$this->madrasahsLabel()
            : 'যাচাই করা '.$this->madrasahsLabel().'র তালিকা';

        return $base.', '.$upazila->name_bn.' উপজেলা, '.$upazila->district->name_bn.' জেলা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ।';
    }

    /** The name in the current locale (stored name_en / name_bn). */
    public function displayName(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name_bn;
    }
}
