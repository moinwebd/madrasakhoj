<?php

namespace App\Http\Controllers;

use App\Models\Madrasah;
use App\Models\Union;

class UnionController extends Controller
{
    /** Union page, e.g. /union/mymensingh-fulbaria-bakta — "বক্তার মাদ্রাসা" (SEO). */
    public function show(string $slug)
    {
        $union = Union::with(['upazila.district.division'])->where('slug', $slug)->firstOrFail();

        $madrasahs = Madrasah::with(['district', 'division', 'upazila', 'union'])
            ->where('verified', true)->where('union_id', $union->id)
            ->orderBy('name_bn')->paginate(12);

        // Other unions of the same upazila (internal links), with counts.
        $otherUnions = $union->upazila->unions()
            ->withCount(['madrasahs' => fn ($q) => $q->where('verified', true)])
            ->where('id', '!=', $union->id)
            ->orderBy('name_bn')->get();

        return view('unions.show', compact('union', 'madrasahs', 'otherUnions'));
    }
}
