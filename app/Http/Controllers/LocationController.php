<?php

namespace App\Http\Controllers;

use App\Models\Union;
use App\Models\Village;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Lightweight public read-only location endpoints for the on-demand
 * cascade levels (Union / Village). Only id, localized name and
 * slug are returned — never internal columns. Unknown parents return
 * an empty list, never an error. Results are cached for one hour;
 * unions and villages change only on reseed.
 */
class LocationController extends Controller
{
    /** Unions of one upazila: GET /locations/unions?upazila_id=123 */
    public function unions(Request $request): JsonResponse
    {
        $upazilaId = (int) $request->query('upazila_id', 0);
        if ($upazilaId <= 0 && $request->filled('upazila')) {
            // Listing filter uses slugs, not ids.
            $upazilaId = (int) \App\Models\Upazila::where('slug', $request->query('upazila'))->value('id');
        }

        if ($upazilaId <= 0) {
            return response()->json([]);
        }

        $locale = app()->getLocale();

        $unions = Cache::remember(
            "locations:unions:{$upazilaId}:{$locale}",
            3600,
            fn () => Union::where('upazila_id', $upazilaId)
                ->orderBy('name_bn')
                ->get(['id', 'name_en', 'name_bn', 'slug'])
                ->map(fn (Union $u) => [
                    'id' => $u->id,
                    'name' => $locale === 'en' ? $u->name_en : $u->name_bn,
                    'slug' => $u->slug,
                ])->values()->all()
        );

        return response()->json($unions);
    }

    /** Villages of one union: GET /locations/villages?union_id=123 */
    public function villages(Request $request): JsonResponse
    {
        $unionId = (int) $request->query('union_id', 0);

        if ($unionId <= 0) {
            return response()->json([]);
        }

        $locale = app()->getLocale();

        $villages = Cache::remember(
            "locations:villages:{$unionId}:{$locale}",
            3600,
            fn () => Village::where('union_id', $unionId)
                ->orderBy('name_bn')
                ->get(['id', 'name_en', 'name_bn', 'slug'])
                ->map(fn (Village $v) => [
                    'id' => $v->id,
                    'name' => $locale === 'en' ? $v->name_en : $v->name_bn,
                    'slug' => $v->slug,
                ])->values()->all()
        );

        return response()->json($villages);
    }
}
