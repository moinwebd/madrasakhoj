<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessCoverImage;
use App\Models\Madrasah;
use App\Support\AdminLog;
use App\Support\CoverImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Cover image: ONE compressed photo per madrasah (not a gallery).
 * Admin-only upload/remove on the verification detail page.
 * The file is converted to WebP (max 1200px, ~200 KB) in a queued
 * job — the request only validates + stashes the raw upload and
 * returns immediately; the worker does the slow compression.
 * Only the madrasah's own verified photo may be uploaded — never
 * a stock photo or another madrasah's photo (see README).
 */
class CoverImageController extends Controller
{
    public function store(Request $request, Madrasah $madrasah)
    {
        $request->validate([
            // Upload max is 2 MB; files over 200 KB are NOT rejected —
            // they are compressed automatically to a WebP of 200 KB or
            // less (Moin, 9 Dec 2026 15:26).
            'cover' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        $contents = $request->file('cover')->get();

        // Reject a corrupt/undecodable upload in the request itself
        // (cheap check) — the job would otherwise fail silently.
        CoverImage::checkContents($contents);

        // The admin's new live cover supersedes any pending cover
        // request — drop those, or approving one later would
        // overwrite this newer decision (see fix 11).
        $this->clearPendingRequests($madrasah, 'cover');

        // Stash the raw bytes for the worker; the output filename is
        // derived from this token, so a job retry overwrites the
        // same file instead of orphaning a second one.
        $tempPath = 'covers/tmp/'.Str::random(10);
        Storage::disk('public')->put($tempPath, $contents);

        ProcessCoverImage::dispatch(
            $madrasah->id,
            $tempPath,
            'live',
            null,
            $madrasah->cover_image_path,
        );

        AdminLog::record(
            'madrasah.cover.upload',
            $madrasah,
            'কভার ছবি আপলোড করা হয়েছে (প্রক্রিয়াধীন): ' . ($madrasah->name_bn ?? $madrasah->name)
        );

        return back()->with('success', __('ui.flash.cover_queued'));
    }

    public function destroy(Madrasah $madrasah)
    {
        $oldPath = $madrasah->cover_image_path;

        $madrasah->update([
            'cover_image_path' => null,
            'cover_image_width' => null,
            'cover_image_height' => null,
        ]);

        CoverImage::delete($oldPath);

        // Removing the live cover also drops any pending cover
        // request — approving it later would silently restore a
        // cover the admin just decided to remove.
        $this->clearPendingRequests($madrasah, 'cover');

        AdminLog::record(
            'madrasah.cover.remove',
            $madrasah,
            'কভার ছবি সরানো হয়েছে: ' . ($madrasah->name_bn ?? $madrasah->name)
        );

        return back()->with('success', __('ui.flash.cover_removed'));
    }

    /**
     * Drop pending requests of one kind (and their files) — mirrors
     * the rep-side clearStalePending. A pending request is stale
     * once the admin uploads or removes the live image of that kind.
     */
    protected function clearPendingRequests(Madrasah $madrasah, string $kind): void
    {
        $stale = $madrasah->coverRequests()->pending()->ofKind($kind)->get();
        foreach ($stale as $request) {
            CoverImage::delete($request->path);
            $request->delete();
        }
    }
}
