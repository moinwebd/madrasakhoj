<?php

namespace App\Http\Controllers;

use App\Models\Madrasah;
use App\Models\Report;
use Illuminate\Http\Request;

/**
 * Public "তথ্য ভুল আছে?" form on a madrasah profile. The report is
 * saved as pending only — it never changes the profile. An admin
 * reviews it on the Reported Information page.
 */
class ReportController extends Controller
{
    public function store(Request $request, string $slug)
    {
        // The route parameter is {slug}, not {madrasah} — implicit
        // model binding by $madrasah would resolve to an empty model
        // (madrasah_id null → 500), so look it up by slug here.
        $madrasah = Madrasah::where('slug', $slug)->where('verified', true)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        Report::create(array_merge($validated, [
            'madrasah_id' => $madrasah->id,
            'status' => 'pending',
        ]));

        return back()->with('success', __('ui.flash.report_received'));
    }
}
