<?php

namespace App\Http\Controllers;

use App\Models\Madrasah;
use App\Models\Upazila;

class UpazilaController extends Controller
{
    /** Upazila page, e.g. /upazila/mymensingh-fulbaria — "ফুলবাড়িয়ার মাদ্রাসা" (SEO). */
    public function show(string $slug)
    {
        $upazila = Upazila::with(['district.division'])->where('slug', $slug)->firstOrFail();
        $madrasahs = Madrasah::with(['district', 'division'])
            ->where('verified', true)->where('upazila_id', $upazila->id)
            ->orderBy('name_bn')->paginate(24);

        // Other upazilas of the same district (internal links).
        $otherUpazilas = $upazila->district->upazilas()
            ->withCount(['madrasahs' => fn ($q) => $q->where('verified', true)])
            ->where('id', '!=', $upazila->id)
            ->orderBy('name_bn')->get();

        return view('upazilas.show', compact('upazila', 'madrasahs', 'otherUpazilas'));
    }
}
