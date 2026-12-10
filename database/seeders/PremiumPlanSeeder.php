<?php

namespace Database\Seeders;

use App\Models\PremiumPlan;
use Illuminate\Database\Seeder;

/**
 * Starter premium plans. PRICES ARE PLACEHOLDERS — Moin must review
 * and set the real prices from the admin dashboard
 * (/admin/premium-plans) before going live. The map gold pin is
 * FREE (price ৳0): a representative can request it on its own
 * without any bKash/Nagad payment, and admin approval grants the
 * gold pin for 30 days. Any madrasah with an active premium
 * placement also gets the gold pin automatically; the map plan row
 * exists so its price can be set later if Moin ever wants to
 * charge for it separately.
 */
class PremiumPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'placement' => 'homepage',
                'name' => 'হোমপেজ ফিচার্ড',
                'price_bdt' => 2000,
                'duration_days' => 30,
                'max_slots' => 3,
                'is_active' => true,
            ],
            [
                'placement' => 'listing',
                'name' => 'তালিকার উপরে',
                'price_bdt' => 1200,
                'duration_days' => 30,
                'max_slots' => 3,
                'is_active' => true,
            ],
            [
                'placement' => 'district',
                'name' => 'জেলা / উপজেলা / শহর পেজের উপরে',
                'price_bdt' => 800,
                'duration_days' => 30,
                'max_slots' => 3,
                'is_active' => true,
            ],
            [
                'placement' => 'map',
                'name' => 'ম্যাপে সোনালি পিন (অ্যাড-অন)',
                'price_bdt' => 0,
                'duration_days' => 30,
                'max_slots' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($plans as $plan) {
            PremiumPlan::updateOrCreate(
                ['placement' => $plan['placement']],
                $plan
            );
        }
    }
}
