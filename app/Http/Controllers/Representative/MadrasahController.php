<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Madrasah;
use Illuminate\Http\Request;

/**
 * Representative's own madrasah pages (dashboard redesign): the
 * read-only Madrasah Information page and the Logo & Cover Image
 * page. Both are view/upload pages only — nothing here edits the
 * live profile directly. Updates go through the update-request
 * flow; logo/cover changes go through the pending-approval flow.
 */
class MadrasahController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    /** Read-only summary of the rep's own madrasah. */
    public function show(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $madrasah->load(['district', 'division', 'upazila']);

        return view('representatives.madrasah.show', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
        ]);
    }

    /** Logo + cover image management (current preview, upload, replace, remove). */
    public function branding(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $madrasah->load(['district', 'division', 'upazila']);

        return view('representatives.madrasah.branding', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'pendingCoverRequests' => $madrasah->coverRequests()
                ->pending()->ofKind('cover')->with('user')->orderByDesc('created_at')->get(),
            'pendingLogoRequests' => $madrasah->coverRequests()
                ->pending()->ofKind('logo')->with('user')->orderByDesc('created_at')->get(),
        ]);
    }
}
