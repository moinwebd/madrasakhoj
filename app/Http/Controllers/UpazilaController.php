<?php

namespace App\Http\Controllers;

use App\Models\Madrasah;
use App\Models\Upazila;
use App\Support\Premium;

class UpazilaController extends Controller
{
    /** Upazila page, e.g. /upazila/mymensingh-fulbaria — "ফুলবাড়িয়ার মাদ্রাসা" (SEO). */
    public function show(string $slug)
    {
        $upazila = Upazila::with(['district.division'])->where('slug', $slug)->firstOrFail();

        // Premium top slots for THIS upazila (district placement, max
        // 3) — above the list, excluded from the paginated list.
        $orderedPremiumIds = Premium::activeRequests('district', null, $upazila->id)->pluck('madrasah_id')->all();
        $premiumMadrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)->where('upazila_id', $upazila->id)
            ->whereIn('id', $orderedPremiumIds)->get()
            ->sortBy(fn (Madrasah $m) => array_search($m->id, $orderedPremiumIds))->values();

        $madrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)->where('upazila_id', $upazila->id)
            ->when($premiumMadrasahs->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $premiumMadrasahs->pluck('id')->all()))
            ->orderBy('name_bn')->paginate(12);

        // Other upazilas of the same district (internal links).
        $otherUpazilas = $upazila->district->upazilas()
            ->withCount(['madrasahs' => fn ($q) => $q->where('verified', true)])
            ->where('id', '!=', $upazila->id)
            ->orderBy('name_bn')->get();

        // Unions of this upazila, linked to their union pages.
        $unions = $upazila->unions()
            ->withCount(['madrasahs' => fn ($q) => $q->where('verified', true)])
            ->orderBy('name_bn')->get();

        return view('upazilas.show', compact('upazila', 'madrasahs', 'premiumMadrasahs', 'otherUpazilas', 'unions'));
    }
}
