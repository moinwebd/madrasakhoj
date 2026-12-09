<?php

namespace App\Models;

use App\Support\Bengali;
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

    /** Possessive form, e.g. হাটহাজারী → হাটহাজারীর. */
    public function genitiveName(): string
    {
        return Bengali::genitive($this->name_bn);
    }

    public function seoTitle(): string
    {
        return $this->genitiveName().' মাদ্রাসা | MadrasaKhoj';
    }

    public function seoDescription(int $count): string
    {
        if ($count > 0) {
            return $this->genitiveName().' '.Bengali::digits($count).'টি যাচাই করা মাদ্রাসা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ। '.$this->district->name_bn.' জেলার '.$this->name_bn.' উপজেলার মাদ্রাসা খুঁজুন।';
        }

        return $this->genitiveName().' যাচাই করা মাদ্রাসার তালিকা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ। '.$this->district->name_bn.' জেলার '.$this->name_bn.' উপজেলার মাদ্রাসা খুঁজুন।';
    }
}
