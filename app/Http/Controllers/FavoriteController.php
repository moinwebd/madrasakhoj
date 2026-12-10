<?php

namespace App\Http\Controllers;

use App\Models\Madrasah;
use App\Support\Favorites;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /**
     * Guest favorites page — "আমার পছন্দের মাদ্রাসা". Reads IDs from
     * the visitor's own cookie and shows only verified madrasahs.
     * A stale ID (deleted / unverified since saving) simply disappears.
     */
    public function index(Request $request)
    {
        $ids = Favorites::ids($request);

        $madrasahs = $ids === []
            ? collect()
            : Madrasah::with(['district', 'division', 'upazila'])
                ->where('verified', true)
                ->whereIn('id', $ids)
                ->orderBy('name_bn')
                ->get();

        return view('madrasahs.favorites', [
            'madrasahs' => $madrasahs,
            'favoriteIds' => $madrasahs->pluck('id')->all(),
        ]);
    }

    /**
     * Add or remove one madrasah from the visitor's favorites.
     * CSRF-protected POST, lightly throttled. Only a verified,
     * public madrasah can be favorited — anything else is a 404.
     */
    public function toggle(Request $request, string $slug)
    {
        $madrasah = Madrasah::where('slug', $slug)->where('verified', true)->firstOrFail();

        $ids = Favorites::toggle($request, $madrasah->id);
        $added = in_array($madrasah->id, $ids, true);

        return back()
            ->withCookie(Favorites::cookie($ids))
            ->with('success', $added
                ? __('ui.flash.favorite_added')
                : __('ui.flash.favorite_removed'));
    }
}
