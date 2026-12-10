<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Madrasah;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use App\Support\AdminLog;
use App\Support\Notify;
use App\Support\Premium;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Premium request review (admin only). The admin verifies the
 * bKash/Nagad transaction by hand — there is no payment gateway —
 * and only then approves. Approval takes the price from the plan
 * at that moment (never from user input) and stamps the expiry.
 * Paid never implies verified: only verified madrasahs can go
 * premium, and approval never changes verification status.
 */
class PremiumRequestController extends Controller
{
    public function index()
    {
        return view('admin.premium-requests.index', [
            'pending' => PremiumRequest::pending()
                ->with(['madrasah', 'plan', 'user'])->orderByDesc('created_at')->get(),
            'decided' => PremiumRequest::where('status', '!=', 'pending')
                ->with(['madrasah', 'plan', 'user', 'reviewedBy'])
                ->orderByDesc('reviewed_at')->limit(30)->get(),
        ]);
    }

    /** Admin creates a request on a madrasah's behalf. */
    public function create()
    {
        return view('admin.premium-requests.create', [
            'madrasahs' => Madrasah::where('verified', true)->orderBy('name_bn')->get(['id', 'name', 'name_bn', 'slug']),
            'plans' => Premium::requestablePlans(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(array_merge(
            ['madrasah_id' => ['required', 'integer', 'exists:madrasahs,id']],
            Premium::requestRules()
        ));

        $madrasah = Madrasah::findOrFail($request->input('madrasah_id'));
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
            'admin_notes' => $request->input('admin_notes'),
        ]);

        AdminLog::record('premium-request.create', $madrasah, 'প্রিমিয়াম অনুরোধ (অ্যাডমিনের পক্ষে): '.$madrasah->displayName());

        return redirect()->route('admin.premium-requests.index')
            ->with('success', __('ui.flash.premium_request_created'));
    }

    public function approve(Request $request, PremiumRequest $premiumRequest)
    {
        if ($premiumRequest->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed_request'));
        }

        $madrasah = $premiumRequest->madrasah;

        // The slot check + approval are one transaction, with the plan
        // row locked — two admins approving at once must not both see
        // the last free slot and oversell it.
        $error = DB::transaction(function () use ($premiumRequest, $madrasah, $request) {
            $plan = PremiumPlan::whereKey($premiumRequest->premium_plan_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Re-check everything at approval time — a madrasah may have
            // been unverified, or the slots filled, since the request.
            if (! $madrasah->verified) {
                return __('ui.premium.not_verified');
            }

            if (! $plan->is_active) {
                return __('ui.premium.plan_inactive');
            }

            if (Premium::activeFor($madrasah, $plan->placement) !== null) {
                return __('ui.premium.already_active');
            }

            if (! Premium::slotsAvailableFor($plan, $madrasah)) {
                return __('ui.premium.slots_full');
            }

            $premiumRequest->update([
                'status' => 'approved',
                // Price is snapshotted from the plan NOW — never from input.
                'price_bdt' => $plan->price_bdt,
                'starts_at' => now(),
                'expires_at' => now()->addDays($plan->duration_days),
                'admin_notes' => $request->input('admin_notes', $premiumRequest->admin_notes),
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        $plan = $premiumRequest->plan;

        AdminLog::record(
            'premium-request.approve',
            $madrasah,
            'প্রিমিয়াম অনুমোদন: '.$madrasah->displayName().' ('.$plan->name.', ৳'.number_format($plan->price_bdt).')'
        );

        // The requesting rep gets an in-app notification + queued
        // email (skipped when the admin created the request).
        Notify::premiumRequestDecided($premiumRequest->fresh());

        return back()->with('success', __('ui.flash.premium_request_approved'));
    }

    public function reject(Request $request, PremiumRequest $premiumRequest)
    {
        $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]);

        if ($premiumRequest->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed_request'));
        }

        $premiumRequest->update([
            'status' => 'rejected',
            'admin_notes' => $request->input('admin_notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        AdminLog::record(
            'premium-request.reject',
            $premiumRequest->madrasah,
            'প্রিমিয়াম অনুরোধ বাতিল: '.$premiumRequest->madrasah->displayName()
        );

        Notify::premiumRequestDecided($premiumRequest->fresh());

        return back()->with('success', __('ui.flash.premium_request_rejected'));
    }
}
