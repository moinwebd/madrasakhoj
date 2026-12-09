<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Models\Madrasah;
use Illuminate\Http\Request;

class MadrasahController extends Controller
{
    /** Homepage: one big search + browse by division/district + total count. */
    public function home()
    {
        $districts = District::withCount(['madrasahs' => fn ($q) => $q->where('verified', true)])
            ->orderBy('name_bn')->get();

        // Top districts by verified count — Mymensingh first (SEO
        // priority), then the rest by count. Used for internal links.
        $topDistricts = $districts->sortByDesc('madrasahs_count')->values();
        $mymensingh = $topDistricts->firstWhere('slug', 'mymensingh');
        if ($mymensingh) {
            $topDistricts = $topDistricts->reject(fn ($d) => $d->slug === 'mymensingh')
                ->prepend($mymensingh)->take(12)->values();
        } else {
            $topDistricts = $topDistricts->take(12)->values();
        }

        return view('home', [
            'totalMadrasahs' => Madrasah::where('verified', true)->count(),
            'divisions' => Division::withCount(['madrasahs' => fn ($q) => $q->where('verified', true)])
                ->orderBy('name_bn')->get(),
            'districts' => $districts,
            'topDistricts' => $topDistricts,
            'cities' => City::orderBy('name_bn')->get(),
        ]);
    }

    /** Listing page with all filters. Only verified madrasahs are public. */
    public function index(Request $request)
    {
        $query = Madrasah::with(['district', 'division'])->where('verified', true);

        if ($request->filled('q')) {
            $q = $request->string('q');
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('name_bn', 'like', "%{$q}%");
            });
        }
        if ($request->filled('division')) {
            $query->whereHas('division', fn ($d) => $d->where('slug', $request->string('division')));
        }
        if ($request->filled('district')) {
            $query->whereHas('district', fn ($d) => $d->where('slug', $request->string('district')));
        }
        if ($request->filled('type') && in_array($request->string('type'), array_keys(Madrasah::TYPES), true)) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('gender') && in_array($request->string('gender'), array_keys(Madrasah::GENDERS), true)) {
            $query->where('gender', $request->string('gender'));
        }
        if ($request->filled('level') && in_array($request->string('level'), array_keys(Madrasah::LEVELS), true)) {
            $query->where('level', $request->string('level'));
        }
        if ($request->boolean('residential')) {
            $query->where('residential', true);
        }
        if ($request->boolean('admission_open')) {
            $query->where('admission_open', true);
        }

        return view('madrasahs.index', [
            'madrasahs' => $query->orderBy('name_bn')->paginate(24)->withQueryString(),
            'divisions' => Division::orderBy('name_bn')->get(),
            'districts' => District::orderBy('name_bn')->get(),
            'types' => Madrasah::TYPES,
            'genders' => Madrasah::GENDERS,
            'levels' => Madrasah::LEVELS,
        ]);
    }

    /** Single madrasah profile page (+ EducationalOrganization JSON-LD in the view). */
    public function show(string $slug)
    {
        $madrasah = Madrasah::with([
                'district', 'division', 'upazila',
                'jobs' => fn ($q) => $q->approved(),
                'approvedReviews' => fn ($q) => $q->orderByDesc('created_at'),
            ])
            ->where('slug', $slug)->where('verified', true)->firstOrFail();

        // Average rating over approved reviews only; null when none exist
        // (the view then shows no rating at all — never a made-up number).
        $averageRating = $madrasah->averageRating();
        $reviewsCount = $madrasah->approvedReviews->count();

        return view('madrasahs.show', compact('madrasah', 'averageRating', 'reviewsCount'));
    }

    /** District page, e.g. /jela/mymensingh — "ময়মনসিংহের মাদ্রাসা" (SEO). */
    public function district(string $slug)
    {
        $district = District::with('division')->where('slug', $slug)->firstOrFail();
        $madrasahs = Madrasah::with(['district', 'division'])
            ->where('verified', true)->where('district_id', $district->id)
            ->orderBy('name_bn')->paginate(24);

        // Nearby districts in the same division (internal links).
        $nearbyDistricts = District::where('division_id', $district->division_id)
            ->where('id', '!=', $district->id)
            ->orderBy('name_bn')->get();

        // This district's upazilas, with verified madrasah counts.
        $upazilas = $district->upazilas()
            ->withCount(['madrasahs' => fn ($q) => $q->where('verified', true)])
            ->orderBy('name_bn')->get();

        return view('districts.show', compact('district', 'madrasahs', 'nearbyDistricts', 'upazilas'));
    }
}
