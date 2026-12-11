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
 * Representative cover/logo uploads (Moin, 10 Dec 2026; sync since
 * 11 Dec 2026).
 *
 * NO admin approval: the rep's upload replaces the live image
 * directly (mode 'live', same as an admin upload). Files are 200 KB
 * or smaller (max:200 — larger files are rejected in the request
 * with a clear message instead of being compressed), so the WebP
 * conversion (max 1200px cover / 512px logo, 200 KB or less) runs
 * RIGHT HERE in the request — no background queue, the image shows
 * on the profile immediately. Only the madrasah's own verified
 * photo/logo may be uploaded.
 */
class CoverRequestController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    public function store(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $request->validate([
            'cover' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:200'],
        ]);

        // A stale pending request (filed before direct uploads) must
        // not survive: an admin approving it later would overwrite
        // this new live cover. Scoped to kind 'cover' so a pending
        // LOGO request is never touched here.
        $this->clearStalePending($madrasah, 'cover');

        $contents = $request->file('cover')->get();

        // Reject a corrupt upload in the request itself — the job
        // would otherwise fail silently in the background.
        CoverImage::checkContents($contents);

        // Stash the raw bytes, then convert + swap in RIGHT NOW in
        // this request (dispatchNow — never the queue). The file is
        // 200 KB or smaller, so conversion is fast, and the rep sees
        // the new image on the profile immediately instead of waiting
        // for a queue worker that may not be running.
        $tempPath = 'covers/tmp/'.Str::random(10);
        Storage::disk('public')->put($tempPath, $contents);

        try {
            // Run the conversion inline, right now in this request
            // (the job's handle() is self-contained: convert, swap
            // in, clean up). Never the queue — the file is 200 KB or
            // smaller, so this is fast, and the rep sees the new
            // image on the profile immediately.
            (new ProcessCoverImage(
                $madrasah->id,
                $tempPath,
                'live',
                $request->user()->id,
                $madrasah->cover_image_path,
            ))->handle();
        } catch (\Throwable $e) {
            report($e);
            Storage::disk('public')->delete($tempPath);

            return back()->with('error', __('ui.flash.image_failed'));
        }

        $width = $madrasah->fresh()->cover_image_width ?? CoverImage::MAX_WIDTH;

        return back()->with('success', __('ui.flash.cover_uploaded', ['size' => $width]));
    }

    /** Remove the rep's own live cover (falls back to the branded band). */
    public function destroy(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        if (! $madrasah->cover_image_path) {
            return back()->with('error', __('ui.rep.no_cover'));
        }

        $this->clearStalePending($madrasah, 'cover');

        $oldPath = $madrasah->cover_image_path;

        $madrasah->update([
            'cover_image_path' => null,
            'cover_image_width' => null,
            'cover_image_height' => null,
        ]);

        CoverImage::delete($oldPath);

        return back()->with('success', __('ui.flash.cover_removed'));
    }

    /**
     * Logo uploads — same direct flow as covers: no approval, 200 KB
     * cap, same immediate conversion (max 512px, transparency kept).
     */
    public function storeLogo(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:200'],
        ]);

        $this->clearStalePending($madrasah, 'logo');

        $contents = $request->file('logo')->get();

        CoverImage::checkContents($contents, 'logo');

        // Same immediate processing as covers (see store()): the
        // file is 200 KB or smaller, so convert + swap in now.
        $tempPath = 'logos/tmp/'.Str::random(10);
        Storage::disk('public')->put($tempPath, $contents);

        try {
            (new ProcessCoverImage(
                $madrasah->id,
                $tempPath,
                'live',
                $request->user()->id,
                $madrasah->logo_image_path,
                'logo',
            ))->handle();
        } catch (\Throwable $e) {
            report($e);
            Storage::disk('public')->delete($tempPath);

            return back()->with('error', __('ui.flash.image_failed'));
        }

        $width = $madrasah->fresh()->logo_image_width ?? 512;

        return back()->with('success', __('ui.flash.logo_uploaded', ['size' => $width]));
    }

    /** Remove the rep's own live logo (falls back to the default icon). */
    public function destroyLogo(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        if (! $madrasah->logo_image_path) {
            return back()->with('error', __('ui.rep.no_logo'));
        }

        $this->clearStalePending($madrasah, 'logo');

        $oldPath = $madrasah->logo_image_path;

        $madrasah->update([
            'logo_image_path' => null,
            'logo_image_width' => null,
            'logo_image_height' => null,
        ]);

        CoverImage::delete($oldPath);

        return back()->with('success', __('ui.flash.logo_removed'));
    }

    /** Delete a pre-change pending request (and its file) of one kind. */
    protected function clearStalePending(Madrasah $madrasah, string $kind): void
    {
        $stale = $madrasah->coverRequests()->pending()->ofKind($kind)->first();
        if ($stale) {
            CoverImage::delete($stale->path);
            $stale->delete();
        }
    }
}
