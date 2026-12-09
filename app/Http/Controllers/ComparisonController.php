<?php

namespace App\Http\Controllers;

use App\Models\Madrasah;
use Illuminate\Http\Request;

class ComparisonController extends Controller
{
    /**
     * Side-by-side comparison (Phase 3) — /tulona?ids[]=1&ids[]=2.
     * Exactly 2 or 3 verified madrasahs. Anything else (too few, too
     * many, unknown or unverified ids) goes back to the listing with an
     * error — no partial or invented comparison is ever shown.
     */
    public function show(Request $request)
    {
        $ids = $request->input('ids', []);

        if (! is_array($ids)) {
            $ids = [$ids];
        }

        // Keep only positive integers, in the order the user picked.
        $ids = collect($ids)
            ->map(fn ($id) => filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (count($ids) < 2 || count($ids) > 3) {
            return redirect()->route('madrasahs.index')->with(
                'error',
                'তুলনা করতে ২ বা ৩টি মাদ্রাসা বেছে নিন।'
            );
        }

        $madrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn ($m) => array_search($m->id, $ids))
            ->values();

        // Every requested id must be a real, verified madrasah.
        if ($madrasahs->count() !== count($ids)) {
            return redirect()->route('madrasahs.index')->with(
                'error',
                'বেছে নেওয়া কোনো মাদ্রাসা পাওয়া যায়নি — আবার চেষ্টা করুন।'
            );
        }

        return view('madrasahs.compare', compact('madrasahs'));
    }
}
