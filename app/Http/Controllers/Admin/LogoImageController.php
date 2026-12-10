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
 * Madrasah logo: ONE logo per madrasah (not a gallery). Mirrors
 * the cover-image flow exactly — admin-only upload/remove, the
 * file is converted to WebP (max 512px, ~200 KB, transparency
 * preserved) in a queued job; the request only validates +
 * stashes the raw upload and returns immediately. Only the
 * madrasah's own logo may be uploaded — never a stock image or
 * another madrasah's logo (see README).
 */
class LogoImageController extends Controller
{
    public function store(Request $request, Madrasah $madrasah)
    {
        $request->validate([
            // Upload max is 2 MB; files over 200 KB are NOT rejected —
            // they are compressed automatically to a WebP of 200 KB or
            // less (same rule as covers, Moin, 9 Dec 2026 15:26).
            'logo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        $contents = $request->file('logo')->get();

        // Reject a corrupt/undecodable upload in the request itself
        // (cheap check) — the job would otherwise fail silently.
        CoverImage::checkContents($contents, 'logo');

        // The admin's new live logo supersedes any pending logo
        // request — drop those, or approving one later would
        // overwrite this newer decision (see fix 11).
        $this->clearPendingRequests($madrasah, 'logo');

        // Stash the raw bytes for the worker; the output filename is
        // derived from this token, so a job retry overwrites the
        // same file instead of orphaning a second one.
        $tempPath = 'logos/tmp/'.Str::random(10);
        Storage::disk('public')->put($tempPath, $contents);

        ProcessCoverImage::dispatch(
            $madrasah->id,
            $tempPath,
            'live',
            null,
            $madrasah->logo_image_path,
            'logo',
        );

        AdminLog::record(
            'madrasah.logo.upload',
            $madrasah,
            'লোগো আপলোড করা হয়েছে (প্রক্রিয়াধীন): '.($madrasah->name_bn ?? $madrasah->name)
        );

        return back()->with('success', __('ui.flash.logo_queued'));
    }

    public function destroy(Madrasah $madrasah)
    {
        $oldPath = $madrasah->logo_image_path;

        $madrasah->update([
            'logo_image_path' => null,
            'logo_image_width' => null,
            'logo_image_height' => null,
        ]);

        CoverImage::delete($oldPath);

        // Removing the live logo also drops any pending logo request
        // — approving it later would silently restore a logo the
        // admin just decided to remove.
        $this->clearPendingRequests($madrasah, 'logo');

        AdminLog::record(
            'madrasah.logo.remove',
            $madrasah,
            'লোগো সরানো হয়েছে: '.($madrasah->name_bn ?? $madrasah->name)
        );

        return back()->with('success', __('ui.flash.logo_removed'));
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
