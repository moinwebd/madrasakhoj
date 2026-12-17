<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Madrasah;

class EbtedayeeController extends Controller
{
    /** All ebtedayee madrasahs — /ebtedayee (SEO, "mohila madrasa" demand). */
    public function index()
    {
        $madrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)->where('type', 'ebtedayee')
            ->orderBy('name_bn')->paginate(12);

        $districts = District::whereHas('madrasahs', fn ($q) => $q->where('verified', true)->where('type', 'ebtedayee'))
            ->withCount(['madrasahs' => fn ($q) => $q->where('verified', true)->where('type', 'ebtedayee')])
            ->get()->sortByDesc('madrasahs_count')->values();

        return view('ebtedayee.index', compact('madrasahs', 'districts'));
    }

    /** Ebtedayee madrasahs of one district — /ebtedayee/{district}. */
    public function district(string $slug)
    {
        $district = District::with('division')->where('slug', $slug)->firstOrFail();

        $madrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)->where('type', 'ebtedayee')
            ->where('district_id', $district->id)
            ->orderBy('name_bn')->paginate(12);

        $otherDistricts = District::whereHas('madrasahs', fn ($q) => $q->where('verified', true)->where('type', 'ebtedayee'))
            ->withCount(['madrasahs' => fn ($q) => $q->where('verified', true)->where('type', 'ebtedayee')])
            ->where('id', '!=', $district->id)
            ->get()->sortByDesc('madrasahs_count')->take(20)->values();

        return view('ebtedayee.district', compact('district', 'madrasahs', 'otherDistricts'));
    }
}
