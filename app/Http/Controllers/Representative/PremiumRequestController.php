<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Madrasah;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use App\Support\Notify;
use App\Support\Premium;
use Illuminate\Http\Request;

/**
 * Representative premium requests (/protinidhi). A rep may request a
 * premium placement ONLY for their own madrasah (MadrasahPolicy),
 * and only for verified madrasahs. The request stays pending until
 * the admin verifies the bKash/Nagad payment by hand and approves —
 * nothing goes premium on request alone.
 */
class PremiumRequestController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    /** The rep's own premium requests, newest first — including rejected ones with the admin's reason. */
    public function index(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        return view('representatives.premium-requests.index', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'requests' => $madrasah->premiumRequests()->with('plan')->orderByDesc('created_at')->paginate(10),
        ]);
    }

    public function create(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        return view('representatives.premium-requests.create', [
            'madrasah' => $madrasah,
            'plans' => Premium::requestablePlans(),
            'pending' => $madrasah->premiumRequests()->pending()->with('plan')->get(),
            'active' => $madrasah->premiumRequests()->active()->with('plan')->get(),
        ]);
    }

    public function store(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);
        $request->validate(Premium::requestRules());

        $plan = PremiumPlan::findOrFail($request->input('premium_plan_id'));

        if (($error = Premium::canRequest($madrasah, $plan)) !== null) {
            return back()->withInput()->with('error', __($error));
        }

        $premiumRequest = PremiumRequest::create([
            'madrasah_id' => $madrasah->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $request->user()->id,
            'status' => 'pending',
            'payment_method' => $request->input('payment_method'),
            'trx_id' => $request->input('trx_id'),
        ]);

        // Admins get an in-app notification + a queued email.
        Notify::newPremiumRequest($premiumRequest);

        return redirect()->route('rep.dashboard', ['madrasah' => $madrasah->id])
            ->with('success', __('ui.flash.premium_request_created'));
    }
}
