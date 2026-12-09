<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Jobs\ProcessCoverImage;
use App\Models\Madrasah;
use App\Support\CoverImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Cover-photo requests (Phase 2). A representative uploads a
 * replacement cover; the raw file is stashed and a queued job
 * compresses it to a WebP of 200 KB or less (see
 * ProcessCoverImage). The file is stored under covers/pending/
 * and stays PENDING until the admin approves it — the live cover
 * never changes on upload.
 */
class CoverRequestController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    public function store(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $request->validate([
            'cover' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        // One pending cover at a time — an older pending file is
        // removed so pending covers never pile up.
        $oldPending = $madrasah->coverRequests()->pending()->first();
        if ($oldPending) {
            CoverImage::delete($oldPending->path);
            $oldPending->delete();
        }

        $contents = $request->file('cover')->get();

        // Reject a corrupt upload in the request itself — the job
        // would otherwise fail silently in the background.
        CoverImage::checkContents($contents);

        // Stash the raw bytes for the worker (see ProcessCoverImage).
        $tempPath = 'covers/tmp/'.Str::random(10);
        Storage::disk('public')->put($tempPath, $contents);

        ProcessCoverImage::dispatch(
            $madrasah->id,
            $tempPath,
            'pending',
            $request->user()->id,
        );

        return back()->with('success', __('ui.flash.cover_request_submitted'));
    }

    /** Cancel the rep's own pending cover request (removes the file). */
    public function destroy(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $pending = $madrasah->coverRequests()->pending()->first();

        if (! $pending) {
            return back()->with('error', __('ui.flash.no_pending_cover'));
        }

        CoverImage::delete($pending->path);
        $pending->delete();

        return back()->with('success', __('ui.flash.cover_request_cancelled'));
    }
}
