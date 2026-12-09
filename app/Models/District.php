<?php

namespace App\Models;

use App\Support\Bengali;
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

    public function upazilas(): HasMany
    {
        return $this->hasMany(Upazila::class);
    }

    /** Possessive form, e.g. ময়মনসিংহ → ময়মনসিংহের. */
    public function genitiveName(): string
    {
        return Bengali::genitive($this->name_bn);
    }

    /** e.g. "ময়মনসিংহের মাদ্রাসা | MadrasaKhoj". */
    public function seoTitle(): string
    {
        return $this->genitiveName().' মাদ্রাসা | MadrasaKhoj';
    }

    public function seoDescription(int $count): string
    {
        if ($count > 0) {
            return $this->genitiveName().' '.Bengali::digits($count).'টি যাচাই করা মাদ্রাসা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ। '.$this->division->name_bn.' বিভাগের '.$this->name_bn.' জেলার মাদ্রাসা খুঁজুন।';
        }

        return $this->genitiveName().' যাচাই করা মাদ্রাসার তালিকা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ। '.$this->division->name_bn.' বিভাগের '.$this->name_bn.' জেলার মাদ্রাসা খুঁজুন।';
    }
}
