<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Madrasah;

class MohilaController extends Controller
{
    /** All girls' madrasahs — /mohila-madrasa (SEO, "mohila madrasa" demand). */
    public function index()
    {
        $madrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)->where('gender', 'girls')
            ->orderBy('name_bn')->paginate(12);

        $districts = District::withCount(['madrasahs' => fn ($q) => $q->where('verified', true)->where('gender', 'girls')])
            ->having('madrasahs_count', '>', 0)
            ->orderByDesc('madrasahs_count')->get();

        return view('mohila.index', compact('madrasahs', 'districts'));
    }

    /** Girls' madrasahs of one district — /mohila-madrasa/{district}. */
    public function district(string $slug)
    {
        $district = District::with('division')->where('slug', $slug)->firstOrFail();

        $madrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)->where('gender', 'girls')
            ->where('district_id', $district->id)
            ->orderBy('name_bn')->paginate(12);

        $otherDistricts = District::withCount(['madrasahs' => fn ($q) => $q->where('verified', true)->where('gender', 'girls')])
            ->having('madrasahs_count', '>', 0)
            ->where('id', '!=', $district->id)
            ->orderByDesc('madrasahs_count')->limit(20)->get();

        return view('mohila.district', compact('district', 'madrasahs', 'otherDistricts'));
    }
}
