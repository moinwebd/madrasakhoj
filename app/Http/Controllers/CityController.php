<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Madrasah;
use App\Support\Premium;

class CityController extends Controller
{
    /**
     * City page, e.g. /shohor/mymensingh — "ময়মনসিংহ শহরের মাদ্রাসা" (SEO).
     * A city page lists its district's verified madrasahs — the city
     * and surrounding area's madrasahs.
     */
    public function show(string $slug)
    {
        $city = City::with(['district.division'])->where('slug', $slug)->firstOrFail();

        // Premium top slots for this city (district placement, scoped
        // to the city's district, max 3) — above the list, excluded
        // from the paginated list.
        $orderedPremiumIds = Premium::activeRequests('district', $city->district_id)->pluck('madrasah_id')->all();
        $premiumMadrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)->where('district_id', $city->district_id)
            ->whereIn('id', $orderedPremiumIds)->get()
            ->sortBy(fn (Madrasah $m) => array_search($m->id, $orderedPremiumIds))->values();

        $madrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)->where('district_id', $city->district_id)
            ->when($premiumMadrasahs->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $premiumMadrasahs->pluck('id')->all()))
            ->orderBy('name_bn')->paginate(12);

        $otherCities = City::where('id', '!=', $city->id)->orderBy('name_bn')->get();

        return view('cities.show', compact('city', 'madrasahs', 'premiumMadrasahs', 'otherCities'));
    }
}
