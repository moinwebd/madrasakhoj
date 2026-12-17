<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Models\Madrasah;
use App\Models\Union;
use App\Models\Upazila;
use App\Support\BanglishSearch;
use App\Support\BotCheck;
use App\Support\Favorites;
use App\Support\Premium;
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
            // Map markers: verified madrasahs WITH verified coordinates
            // only — the 3 without coordinates get no pin at all.
            'mapMarkers' => Madrasah::where('verified', true)
                ->whereNotNull('latitude')->whereNotNull('longitude')
                ->with(['district:id,name_en,name_bn,slug', 'activePremiumRequests'])
                ->select(['id', 'slug', 'name', 'name_bn', 'type', 'district_id', 'latitude', 'longitude'])
                ->orderBy('name_bn')->get()
                ->map(fn (Madrasah $m) => $m->mapMarker())->values()->all(),
            // Premium listings (homepage placement, max 3).
            'premiumMadrasahs' => Premium::activeMadrasahs('homepage'),
        ]);
    }

    /** Listing page with all filters. Only verified madrasahs are public. */
    public function index(Request $request)
    {
        $query = Madrasah::with(['district', 'division', 'upazila', 'activePremiumRequests'])->where('verified', true);

        if ($request->filled('q')) {
            // Banglish search (token-based, spelling variants,
            // structured keywords, place names in either script).
            BanglishSearch::applyToMadrasahs($query, (string) $request->string('q'));
        }
        if ($request->filled('division')) {
            $query->whereHas('division', fn ($d) => $d->where('slug', $request->string('division')));
        }

        // Upazila filter: a submitted upazila is applied only when it
        // really belongs to the selected district (a mismatched one
        // is ignored instead of returning an empty list). The
        // dropdown itself always renders ALL upazilas with a
        // data-parent (district slug) — the cascade JS shows only
        // the chosen district's, so it also works when the district
        // changes without a reload.
        $selectedDistrict = null;
        if ($request->filled('district')) {
            $selectedDistrict = District::where('slug', $request->string('district'))->first();
        }
        $selectedUpazila = null;
        if ($request->filled('upazila')) {
            $upazila = Upazila::where('slug', $request->string('upazila'))->first();
            if ($upazila && ($selectedDistrict === null || $upazila->district_id === $selectedDistrict->id)) {
                $query->where('upazila_id', $upazila->id);
                $selectedUpazila = $upazila;
            }
        }

        // Union filter: applied only when it belongs to the selected
        // upazila (same mismatch-ignoring rule as upazila/district).
        $selectedUnion = null;
        if ($request->filled('union')) {
            $union = Union::where('slug', $request->string('union'))->first();
            if ($union && ($selectedUpazila === null || $union->upazila_id === $selectedUpazila->id)) {
                $query->where('union_id', $union->id);
                $selectedUnion = $union;
            }
        }

        if ($request->filled('district')) {
            $query->whereHas('district', fn ($d) => $d->where('slug', $request->string('district')));
        }
        // $request->string() returns a Stringable, which never matches
        // in a strict in_array — cast to a plain string first.
        if ($request->filled('type') && in_array((string) $request->string('type'), array_keys(Madrasah::TYPES), true)) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('gender') && in_array((string) $request->string('gender'), array_keys(Madrasah::GENDERS), true)) {
            $query->where('gender', $request->string('gender'));
        }
        if ($request->filled('level') && in_array((string) $request->string('level'), array_keys(Madrasah::LEVELS), true)) {
            $query->where('level', $request->string('level'));
        }
        // Board filter: exact board name, only if it exists among
        // verified madrasahs (unknown values are ignored).
        $boards = cache()->remember('madrasah_boards', 3600, fn () => Madrasah::where('verified', true)
            ->whereNotNull('board')->distinct()->orderBy('board')->pluck('board')->all());
        if ($request->filled('board') && in_array((string) $request->string('board'), $boards, true)) {
            $query->where('board', (string) $request->string('board'));
        }
        if ($request->boolean('residential')) {
            $query->where('residential', true);
        }
        if ($request->boolean('admission_open')) {
            $query->where('admission_open', true);
        }

        // Premium top slots (listing placement, max 3): active premium
        // madrasahs that ALSO match the current filters, in slot order
        // (oldest approval first). They are shown above the results and
        // excluded from the paginated list so they do not appear twice.
        $orderedPremiumIds = Premium::activeRequests('listing')->pluck('madrasah_id')->all();
        $premiumMadrasahs = (clone $query)->whereIn('madrasahs.id', $orderedPremiumIds)->get()
            ->sortBy(fn (Madrasah $m) => array_search($m->id, $orderedPremiumIds))->values();
        if ($premiumMadrasahs->isNotEmpty()) {
            $query->whereNotIn('madrasahs.id', $premiumMadrasahs->pluck('id')->all());
        }

        $madrasahs = $query->orderBy('name_bn')->paginate(12)->withQueryString();

        // Map markers for THIS page of the (possibly filtered) listing —
        // only madrasahs with verified coordinates get a pin. Premium
        // madrasahs are excluded from the paginated list above, so
        // their pins are added back here (gold pins).
        $mapMarkers = $madrasahs->getCollection()
            ->merge($premiumMadrasahs)
            ->filter(fn (Madrasah $m) => $m->hasCoordinates())
            ->map(fn (Madrasah $m) => $m->mapMarker())->values()->all();

        $divisions = Division::orderBy('name_bn')->get();
        $districts = District::orderBy('name_bn')->get();
        $upazilas = Upazila::orderBy('name_bn')->get();

        return view('madrasahs.index', [
            'madrasahs' => $madrasahs,
            'premiumMadrasahs' => $premiumMadrasahs,
            'mapMarkers' => $mapMarkers,
            'divisions' => $divisions,
            'districts' => $districts,
            'upazilas' => $upazilas,
            // Slug lookups for the cascade data-parent attributes
            // (district option -> division slug, upazila option ->
            // district slug).
            'divisionSlugs' => $divisions->pluck('slug', 'id'),
            'districtSlugs' => $districts->pluck('slug', 'id'),
            'selectedDistrict' => $selectedDistrict,
            'selectedUpazila' => $selectedUpazila,
            'selectedUnion' => $selectedUnion,
            // Unions of the selected upazila only (4,537 total is too
            // many to render); empty until an upazila is chosen.
            'unions' => $selectedUpazila
                ? $selectedUpazila->unions()->orderBy('name_bn')->get()
                : collect(),
            'types' => Madrasah::TYPES,
            'boards' => $boards,
            'genders' => Madrasah::GENDERS,
            'levels' => Madrasah::LEVELS,
            'favoriteIds' => Favorites::ids($request),
        ]);
    }

    /** Single madrasah profile page (+ EducationalOrganization JSON-LD in the view). */
    public function show(string $slug)
    {
        $madrasah = Madrasah::with([
                'district', 'division', 'upazila', 'union', 'village', 'activePremiumRequests',
                'jobs' => fn ($q) => $q->live(),
                'approvedReviews' => fn ($q) => $q->orderByDesc('created_at'),
            ])
            ->where('slug', $slug)->where('verified', true)->firstOrFail();

        // Profile view counter (Phase 2 analytics): once per session
        // per visitor, and known crawlers are not counted.
        $this->countProfileView($madrasah);

        // Average rating over approved reviews only; null when none exist
        // (the view then shows no rating at all — never a made-up number).
        $averageRating = $madrasah->averageRating();
        $reviewsCount = $madrasah->approvedReviews->count();
        $isFavorite = Favorites::has(request(), $madrasah->id);

        // Related madrasahs: same upazila when known, otherwise same
        // district — verified only, never the profile itself. Gives
        // visitors a next step and links profiles to each other.
        $relatedMadrasahs = Madrasah::with(['district', 'upazila'])
            ->where('verified', true)
            ->where('id', '!=', $madrasah->id)
            ->when($madrasah->upazila_id,
                fn ($q) => $q->where('upazila_id', $madrasah->upazila_id),
                fn ($q) => $q->where('district_id', $madrasah->district_id))
            ->orderBy('name_bn')->limit(6)->get();

        return view('madrasahs.show', compact('madrasah', 'averageRating', 'reviewsCount', 'isFavorite', 'relatedMadrasahs'));
    }

    /**
     * Count one profile view (Phase 2 analytics). Once per session
     * per madrasah, and known crawlers are skipped — a refresh or a
     * search-engine bot does not inflate the count.
     */
    protected function countProfileView(Madrasah $madrasah): void
    {
        $key = "viewed_madrasah_{$madrasah->id}";

        if (BotCheck::isBot(request()->userAgent()) || session()->has($key)) {
            return;
        }

        $madrasah->increment('views_count');
        session()->put($key, true);
    }

    /** District page, e.g. /jela/mymensingh — "ময়মনসিংহের মাদ্রাসা" (SEO). */
    public function district(string $slug)
    {
        $district = District::with('division')->where('slug', $slug)->firstOrFail();

        // Premium top slots for THIS district (district placement, max
        // 3) — shown above the list, excluded from the paginated list.
        $orderedPremiumIds = Premium::activeRequests('district', $district->id)->pluck('madrasah_id')->all();
        $premiumMadrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)->where('district_id', $district->id)
            ->whereIn('id', $orderedPremiumIds)->get()
            ->sortBy(fn (Madrasah $m) => array_search($m->id, $orderedPremiumIds))->values();

        $madrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)->where('district_id', $district->id)
            ->when($premiumMadrasahs->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $premiumMadrasahs->pluck('id')->all()))
            ->orderBy('name_bn')->paginate(12);

        // Nearby districts in the same division (internal links).
        $nearbyDistricts = District::where('division_id', $district->division_id)
            ->where('id', '!=', $district->id)
            ->orderBy('name_bn')->get();

        // This district's upazilas, with verified madrasah counts.
        $upazilas = $district->upazilas()
            ->withCount(['madrasahs' => fn ($q) => $q->where('verified', true)])
            ->orderBy('name_bn')->get();

        // Real numbers for the intro (SEO + trust): verified total for
        // the district including premium slots, girls' count, open
        // admissions, and breakdowns by type and board. Nothing here
        // is estimated — every figure is a live count.
        $base = Madrasah::where('verified', true)->where('district_id', $district->id);
        $stats = [
            'total' => (clone $base)->count(),
            'girls' => (clone $base)->where('gender', 'girls')->count(),
            'admission_open' => (clone $base)->where('admission_open', true)->count(),
            'by_type' => (clone $base)->whereNotNull('type')
                ->selectRaw('type, COUNT(*) as total')->groupBy('type')
                ->orderByDesc('total')->pluck('total', 'type'),
            'by_board' => (clone $base)->whereNotNull('board')
                ->selectRaw('board, COUNT(*) as total')->groupBy('board')
                ->orderByDesc('total')->pluck('total', 'board'),
        ];

        return view('districts.show', compact('district', 'madrasahs', 'premiumMadrasahs', 'nearbyDistricts', 'upazilas', 'stats'));
    }
}
