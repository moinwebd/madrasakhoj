<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Madrasah;
use App\Support\ProfileCompletion;
use Illuminate\Http\Request;

/**
 * Representative dashboard (Phase 2 portal, /protinihi). Shows the
 * rep's own madrasah only: profile completion, pending requests,
 * recent notices and view / contact-click analytics.
 */
class DashboardController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    public function index(Request $request)
    {
        $madrasahs = $this->myMadrasahs($request);

        $madrasah = null;
        if ($request->filled('madrasah')) {
            $madrasah = $madrasahs->firstWhere('id', (int) $request->input('madrasah'));
        }
        $madrasah ??= $madrasahs->first();

        if (! $madrasah) {
            return view('representatives.dashboard', [
                'madrasahs' => $madrasahs,
                'madrasah' => null,
                'completion' => null,
                'clicks' => ['phone' => 0, 'email' => 0, 'website' => 0],
                'pendingUpdateRequests' => collect(),
                'pendingCoverRequests' => collect(),
                'pendingLogoRequests' => collect(),
                'pendingVerification' => null,
                'notices' => collect(),
                'jobs' => collect(),
                'activePremiums' => collect(),
                'pendingPremiumRequests' => collect(),
            ]);
        }

        $madrasah->load(['district', 'division', 'upazila']);

        return view('representatives.dashboard', [
            'madrasahs' => $madrasahs,
            'madrasah' => $madrasah,
            'completion' => ProfileCompletion::for($madrasah),
            'clicks' => $madrasah->contactClickCounts(),
            'pendingUpdateRequests' => $madrasah->updateRequests()
                ->pending()->with('user')->orderByDesc('created_at')->get(),
            'pendingCoverRequests' => $madrasah->coverRequests()
                ->pending()->ofKind('cover')->with('user')->orderByDesc('created_at')->get(),
            'pendingLogoRequests' => $madrasah->coverRequests()
                ->pending()->ofKind('logo')->with('user')->orderByDesc('created_at')->get(),
            'pendingVerification' => $madrasah->verificationRequests()->pending()->first(),
            'notices' => $madrasah->notices()->orderByDesc('created_at')->limit(5)->get(),
            'jobs' => $madrasah->jobs()->orderByDesc('created_at')->limit(10)->get(),
            // Premium listings (advertising): active placements + pending requests.
            'activePremiums' => $madrasah->premiumRequests()->active()->with('plan')->get(),
            'pendingPremiumRequests' => $madrasah->premiumRequests()->pending()->with('plan')->get(),
        ]);
    }
}
