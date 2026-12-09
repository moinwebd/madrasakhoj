<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Division extends Model
{
    protected $fillable = ['name_en', 'name_bn', 'slug'];

    public function districts(): HasMany
    {
        return $this->hasMany(District::class);
    }

    /** The name in the current locale (stored name_en / name_bn). */
    public function displayName(): string
    {
        return app()->getLocale() === 'en' ? $this->name_en : $this->name_bn;
    }

    /** "ঢাকা বিভাগের মাদ্রাসা" / "Madrasahs in Dhaka Division". */
    public function madrasahsLabel(): string
    {
        if (app()->getLocale() === 'en') {
            return 'Madrasahs in '.$this->name_en.' Division';
        }

        return $this->name_bn.' বিভাগের মাদ্রাসা';
    }

    public function madrasahs(): HasMany
    {
        return $this->hasMany(Madrasah::class);
    }
}
