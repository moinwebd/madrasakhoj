<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\CoverRequest;
use App\Models\Madrasah;
use App\Support\CoverImage;
use Illuminate\Http\Request;

/**
 * Cover-photo requests (Phase 2). A representative uploads a
 * replacement cover through the same pipeline as the admin upload
 * (max 2 MB, auto-compressed to a WebP of 200 KB or less). The file
 * is stored under covers/pending/ and stays PENDING until the admin
 * approves it — the live cover never changes on upload.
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

        $cover = CoverImage::store($request->file('cover'), $madrasah->slug, 'covers/pending');

        CoverRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $request->user()->id,
            'path' => $cover['path'],
            'width' => $cover['width'],
            'height' => $cover['height'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'কভার ছবির অনুরোধ জমা হয়েছে — অ্যাডমিন অনুমোদন করলে তবেই প্রোফাইলে দেখাবে।');
    }

    /** Cancel the rep's own pending cover request (removes the file). */
    public function destroy(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $pending = $madrasah->coverRequests()->pending()->first();

        if (! $pending) {
            return back()->with('error', 'বাতিল করার মতো কোনো অপেক্ষমাণ কভার অনুরোধ নেই।');
        }

        CoverImage::delete($pending->path);
        $pending->delete();

        return back()->with('success', 'কভার ছবির অনুরোধ বাতিল করা হয়েছে।');
    }
}
