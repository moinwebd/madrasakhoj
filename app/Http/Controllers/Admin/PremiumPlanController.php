<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PremiumPlan;
use App\Support\AdminLog;
use Illuminate\Http\Request;

/**
 * Premium plan management (admin only). Prices, durations and slot
 * limits are data — the admin changes them here, never in code.
 * Plans are never deleted (old requests keep their pricing context);
 * they are deactivated instead. Deactivating a plan never cancels
 * already-approved premiums — those run until their expiry date.
 */
class PremiumPlanController extends Controller
{
    public function index()
    {
        return view('admin.premium-plans.index', [
            'plans' => PremiumPlan::orderBy('price_bdt')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.premium-plans.form', ['plan' => new PremiumPlan()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $plan = PremiumPlan::create($data);
        AdminLog::record('premium-plan.create', $plan, 'প্রিমিয়াম প্ল্যান তৈরি: '.$plan->name);

        return redirect()->route('admin.premium-plans.index')
            ->with('success', __('ui.flash.premium_plan_saved'));
    }

    public function edit(PremiumPlan $premiumPlan)
    {
        return view('admin.premium-plans.form', ['plan' => $premiumPlan]);
    }

    public function update(Request $request, PremiumPlan $premiumPlan)
    {
        $premiumPlan->update($this->validated($request));
        AdminLog::record('premium-plan.update', $premiumPlan, 'প্রিমিয়াম প্ল্যান হালনাগাদ: '.$premiumPlan->name);

        return redirect()->route('admin.premium-plans.index')
            ->with('success', __('ui.flash.premium_plan_saved'));
    }

    public function toggle(PremiumPlan $premiumPlan)
    {
        $premiumPlan->update(['is_active' => ! $premiumPlan->is_active]);
        AdminLog::record(
            'premium-plan.toggle',
            $premiumPlan,
            'প্রিমিয়াম প্ল্যান '.($premiumPlan->is_active ? 'চালু' : 'বন্ধ').': '.$premiumPlan->name
        );

        return back()->with('success', __('ui.flash.premium_plan_saved'));
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'placement' => ['required', 'string', 'in:'.implode(',', array_keys(PremiumPlan::PLACEMENTS))],
            'name' => ['required', 'string', 'max:100'],
            'price_bdt' => ['required', 'integer', 'min:0', 'max:1000000'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'max_slots' => ['required', 'integer', 'min:1', 'max:10'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
