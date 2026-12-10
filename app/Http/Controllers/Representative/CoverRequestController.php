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
 * Representative cover/logo uploads (Moin, 10 Dec 2026).
 *
 * NO admin approval: the rep's upload replaces the live image
 * directly (mode 'live', same as an admin upload). The queued job
 * converts to WebP (max 1200px cover / 512px logo, 200 KB or less)
 * and swaps it in; the old live file is deleted by the job.
 *
 * Upload cap is 200 KB (max:200) — larger files are rejected in the
 * request with a clear message instead of being compressed. Only the
 * madrasah's own verified photo/logo may be uploaded.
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

        // Stash the raw bytes for the worker (see ProcessCoverImage).
        $tempPath = 'covers/tmp/'.Str::random(10);
        Storage::disk('public')->put($tempPath, $contents);

        ProcessCoverImage::dispatch(
            $madrasah->id,
            $tempPath,
            'live',
            $request->user()->id,
            $madrasah->cover_image_path,
        );

        return back()->with('success', __('ui.flash.cover_queued'));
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
     * cap, same queued compression (max 512px, transparency kept).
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

        $tempPath = 'logos/tmp/'.Str::random(10);
        Storage::disk('public')->put($tempPath, $contents);

        ProcessCoverImage::dispatch(
            $madrasah->id,
            $tempPath,
            'live',
            $request->user()->id,
            $madrasah->logo_image_path,
            'logo',
        );

        return back()->with('success', __('ui.flash.logo_queued'));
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
