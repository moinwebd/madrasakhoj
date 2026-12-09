<?php

namespace App\Http\Controllers\Representative\Concerns;

use App\Models\Madrasah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Shared by the representative controllers: resolve the madrasah the
 * logged-in rep is acting on. A rep may only touch their OWN
 * madrasah — anything else is a 403 via the MadrasahPolicy.
 */
trait ResolvesRepresentativeMadrasah
{
    protected function representativeMadrasah(Request $request, Madrasah $madrasah): Madrasah
    {
        // The base Controller has no authorize() helper, so the Gate
        // facade is used directly (policy: App\Policies\MadrasahPolicy).
        Gate::authorize('manage', $madrasah);

        return $madrasah;
    }

    /** The rep's madrasahs (approved links), for the dashboard switcher. */
    protected function myMadrasahs(Request $request)
    {
        return $request->user()->representedMadrasahs()->orderBy('name_bn')->get();
    }
}
