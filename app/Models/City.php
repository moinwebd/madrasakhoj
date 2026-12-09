<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * City pages cover the 12 city-corporation cities of Bangladesh
 * (Dhaka North + Dhaka South count as one city, Dhaka; Bogura City
 * Corporation was approved in May 2026). Each city maps to its
 * district — the page lists that district's verified madrasahs as
 * the city and surrounding area's madrasahs.
 */
class City extends Model
{
    protected $fillable = ['district_id', 'name_en', 'name_bn', 'slug'];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function seoTitle(): string
    {
        return $this->name_bn.' শহরের মাদ্রাসা | MadrasaKhoj';
    }

    public function seoDescription(int $count): string
    {
        if ($count > 0) {
            return $this->name_bn.' শহর ও আশেপাশের '.\App\Support\Bengali::digits($count).'টি যাচাই করা মাদ্রাসা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ। '.$this->name_bn.' শহরের মাদ্রাসা খুঁজুন।';
        }

        return $this->name_bn.' শহর ও আশেপাশের যাচাই করা মাদ্রাসার তালিকা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ। '.$this->name_bn.' শহরের মাদ্রাসা খুঁজুন।';
    }
}
