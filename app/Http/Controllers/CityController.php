<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Madrasah;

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
        $madrasahs = Madrasah::with(['district', 'division'])
            ->where('verified', true)->where('district_id', $city->district_id)
            ->orderBy('name_bn')->paginate(24);

        $otherCities = City::where('id', '!=', $city->id)->orderBy('name_bn')->get();

        return view('cities.show', compact('city', 'madrasahs', 'otherCities'));
    }
}
