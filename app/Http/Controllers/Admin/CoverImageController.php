<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Madrasah;
use App\Support\AdminLog;
use App\Support\CoverImage;
use Illuminate\Http\Request;

/**
 * Cover image: ONE compressed photo per madrasah (not a gallery).
 * Admin-only upload/remove on the verification detail page.
 * The file is converted to WebP (max 1200px, ~200 KB) before it
 * is stored; the original filename is never trusted or kept.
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

        $oldPath = $madrasah->cover_image_path;

        // Convert first, then swap — a failed conversion keeps the
        // existing cover instead of deleting it.
        $cover = CoverImage::store($request->file('cover'), $madrasah->slug);

        $madrasah->update([
            'cover_image_path' => $cover['path'],
            'cover_image_width' => $cover['width'],
            'cover_image_height' => $cover['height'],
        ]);

        CoverImage::delete($oldPath);

        AdminLog::record(
            'madrasah.cover.upload',
            $madrasah,
            'কভার ছবি আপলোড করা হয়েছে: ' . ($madrasah->name_bn ?? $madrasah->name)
        );

        return back()->with('success', 'কভার ছবি আপলোড করা হয়েছে (WebP, ' . $cover['width'] . '×' . $cover['height'] . ' পিক্সেল)।');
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

        AdminLog::record(
            'madrasah.cover.remove',
            $madrasah,
            'কভার ছবি সরানো হয়েছে: ' . ($madrasah->name_bn ?? $madrasah->name)
        );

        return back()->with('success', 'কভার ছবি সরানো হয়েছে।');
    }
}
