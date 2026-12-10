<?php

namespace App\Support;

use App\Models\Madrasah;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use Illuminate\Database\Eloquent\Collection;

/**
 * Premium listings (advertising) — read-side helpers.
 *
 * Slot limits (max 3 per placement per page) are enforced here and
 * at approval time: homepage and listing are global scopes, while
 * the district placement is scoped per district (district / city
 * pages) or per upazila (upazila pages). Only VERIFIED madrasahs
 * with an approved, unexpired request ever appear as premium.
 */
class Premium
{
    public const MAX_SLOTS_DEFAULT = 3;

    /**
     * Active premium requests for a placement, optionally scoped to
     * one district or upazila. Ordered oldest-approved first so the
     * earliest buyer keeps the top slot.
     */
    public static function activeRequests(string $placement, ?int $districtId = null, ?int $upazilaId = null): Collection
    {
        $query = PremiumRequest::active()
            ->with(['madrasah.district', 'madrasah.division', 'plan'])
            ->whereHas('plan', fn ($q) => $q->where('placement', $placement)->where('is_active', true))
            ->orderBy('starts_at');

        if ($upazilaId !== null) {
            $query->whereHas('madrasah', fn ($q) => $q->where('upazila_id', $upazilaId));
        } elseif ($districtId !== null) {
            $query->whereHas('madrasah', fn ($q) => $q->where('district_id', $districtId));
        }

        // Limit in SQL: never fetch every active request and trim in PHP.
        return $query->limit(self::maxSlots($placement))->get();
    }

    /** Madrasahs for the active requests, in slot order. */
    public static function activeMadrasahs(string $placement, ?int $districtId = null, ?int $upazilaId = null): Collection
    {
        return self::activeRequests($placement, $districtId, $upazilaId)
            ->map(fn (PremiumRequest $r) => $r->madrasah)
            ->filter(fn ($m) => $m !== null && $m->verified)
            ->values();
    }

    /**
     * How many slots a placement allows. One row per placement is the
     * norm (see PremiumPlan), so this is that plan's cap — the same
     * per-plan cap approval checks in slotsAvailable(). When several
     * active plans ever share a placement, the strictest cap wins:
     * the read side must never show more slots than the smallest
     * plan's approval cap allows. (Never max() across plans.)
     */
    public static function maxSlots(string $placement): int
    {
        return (int) (PremiumPlan::active()->where('placement', $placement)->min('max_slots')
            ?? self::MAX_SLOTS_DEFAULT);
    }

    public static function activeCount(string $placement, ?int $districtId = null, ?int $upazilaId = null): int
    {
        return self::activeRequests($placement, $districtId, $upazilaId)->count();
    }

    /** Is there a free slot for this plan in the given scope? */
    public static function slotsAvailable(PremiumPlan $plan, ?int $districtId = null, ?int $upazilaId = null): bool
    {
        return self::activeCount($plan->placement, $districtId, $upazilaId) < $plan->max_slots;
    }

    /**
     * The madrasah's currently active premium request, if any. Only
     * requests on an ACTIVE plan count — deactivating a plan ends the
     * premium state (same rule as Madrasah::isPremium() /
     * activePremiumRequests()).
     */
    public static function activeFor(Madrasah $madrasah, ?string $placement = null): ?PremiumRequest
    {
        $query = $madrasah->premiumRequests()->active()->with('plan')->orderByDesc('starts_at')
            ->whereHas('plan', fn ($q) => $q->where('is_active', true));

        if ($placement !== null) {
            $query->whereHas('plan', fn ($q) => $q->where('placement', $placement));
        }

        return $query->first();
    }

    /** Plans a representative may request (active plans, including the free map pin). */
    public static function requestablePlans(): Collection
    {
        return PremiumPlan::active()
            ->whereIn('placement', PremiumPlan::REQUESTABLE_PLACEMENTS)
            ->orderBy('price_bdt')->get();
    }

    /**
     * Can this madrasah request this plan? Returns a translation key
     * for the blocking reason, or null when the request is allowed.
     */
    public static function canRequest(Madrasah $madrasah, PremiumPlan $plan): ?string
    {
        if (! $madrasah->verified) {
            return 'premium.not_verified';
        }

        if (! $plan->is_active || ! in_array($plan->placement, PremiumPlan::REQUESTABLE_PLACEMENTS, true)) {
            return 'premium.plan_inactive';
        }

        $samePlacement = $madrasah->premiumRequests()
            ->where('premium_plan_id', $plan->id);

        if ((clone $samePlacement)->where('status', 'pending')->exists()) {
            return 'premium.already_pending';
        }

        if ((clone $samePlacement)->active()->exists()) {
            return 'premium.already_active';
        }

        return null;
    }

    /**
     * Is there a free slot to APPROVE this plan for this madrasah?
     * Homepage / listing are global scopes; district placement is
     * checked against both its district page and its upazila page.
     */
    public static function slotsAvailableFor(PremiumPlan $plan, Madrasah $madrasah): bool
    {
        if ($plan->placement === 'district') {
            if (! self::slotsAvailable($plan, $madrasah->district_id)) {
                return false;
            }

            if ($madrasah->upazila_id !== null && ! self::slotsAvailable($plan, null, $madrasah->upazila_id)) {
                return false;
            }

            return true;
        }

        return self::slotsAvailable($plan);
    }

    /** Validation rules shared by the rep + admin request forms. */
    public static function requestRules(): array
    {
        return [
            'premium_plan_id' => ['required', 'integer', 'exists:premium_plans,id'],
            'payment_method' => ['nullable', 'string', 'in:bkash,nagad'],
            'trx_id' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9\-_]+$/', 'required_if:payment_method,bkash,nagad'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
