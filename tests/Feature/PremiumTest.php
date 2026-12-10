<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use App\Models\User;
use App\Support\Premium;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Premium listings (advertising). Paid never implies verified:
 * only verified madrasahs can go premium. Max 3 active premiums
 * per placement per page; the 4th approval is blocked.
 */
class PremiumTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function admin(): User
    {
        return User::where('email', 'admin@madrasakhoj.com')->firstOrFail();
    }

    protected function district(string $slug = 'mymensingh'): District
    {
        return District::where('slug', $slug)->firstOrFail();
    }

    protected function makeMadrasah(array $overrides = []): Madrasah
    {
        return Madrasah::create(array_merge([
            'name' => 'Test Madrasah Alpha',
            'name_bn' => 'টেস্ট মাদ্রাসা আলফা',
            'slug' => 'test-madrasah-alpha-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
            'phone' => '01711111111',
        ], $overrides));
    }

    protected function makeUser(string $email): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);
    }

    protected function makeRep(Madrasah $madrasah, ?User $user = null): User
    {
        $user ??= $this->makeUser('rep-'.$madrasah->id.'@example.com');
        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $this->admin()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }

    protected function homepagePlan(): PremiumPlan
    {
        return PremiumPlan::where('placement', 'homepage')->firstOrFail();
    }

    protected function mapPlan(): PremiumPlan
    {
        return PremiumPlan::where('placement', 'map')->firstOrFail();
    }

    protected function approveRequest(PremiumRequest $request): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.premium-requests.approve', $request))
            ->assertRedirect();
        $this->assertSame('approved', $request->fresh()->status);
    }

    protected function activePremium(Madrasah $madrasah, PremiumPlan $plan): PremiumRequest
    {
        $request = PremiumRequest::create([
            'madrasah_id' => $madrasah->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $this->admin()->id,
            'status' => 'pending',
            'payment_method' => 'bkash',
            'trx_id' => 'TRX'.uniqid(),
        ]);
        $this->approveRequest($request);

        return $request->fresh();
    }

    public function test_seeder_creates_four_starter_plans(): void
    {
        $this->assertSame(4, PremiumPlan::count());
        $this->assertSame(2000, PremiumPlan::where('placement', 'homepage')->first()->price_bdt);
        $this->assertSame(1200, PremiumPlan::where('placement', 'listing')->first()->price_bdt);
        $this->assertSame(800, PremiumPlan::where('placement', 'district')->first()->price_bdt);
        $this->assertSame(0, PremiumPlan::where('placement', 'map')->first()->price_bdt);
        $this->assertSame(3, PremiumPlan::where('placement', 'homepage')->first()->max_slots);
        $this->assertSame(30, PremiumPlan::where('placement', 'homepage')->first()->duration_days);
    }

    public function test_premium_plan_crud_is_admin_only(): void
    {
        $user = $this->makeUser('plain@example.com');

        // Guests are sent to the admin login page; logged-in
        // non-admins get a 404 (panel hides itself from them).
        $this->get(route('admin.premium-plans.index'))->assertRedirect($this->adminUrl());
        $this->actingAs($user)->get(route('admin.premium-plans.index'))
            ->assertNotFound();
        $this->actingAs($user)->post(route('admin.premium-plans.store'), [
            'placement' => 'homepage',
            'name' => 'Hacker Plan',
            'price_bdt' => 1,
            'duration_days' => 30,
            'max_slots' => 3,
        ])->assertNotFound();
        $this->assertDatabaseMissing('premium_plans', ['name' => 'Hacker Plan']);

        $this->actingAs($this->admin())->post(route('admin.premium-plans.store'), [
            'placement' => 'homepage',
            'name' => 'Homepage Test Plan',
            'price_bdt' => 2500,
            'duration_days' => 30,
            'max_slots' => 3,
        ])->assertRedirect(route('admin.premium-plans.index'));
        $this->assertDatabaseHas('premium_plans', ['name' => 'Homepage Test Plan', 'price_bdt' => 2500]);

        $plan = PremiumPlan::where('name', 'Homepage Test Plan')->firstOrFail();
        $this->actingAs($this->admin())->put(route('admin.premium-plans.update', $plan), [
            'placement' => 'homepage',
            'name' => 'Homepage Test Plan',
            'price_bdt' => 3000,
            'duration_days' => 30,
            'max_slots' => 3,
        ])->assertRedirect(route('admin.premium-plans.index'));
        $this->assertSame(3000, $plan->fresh()->price_bdt);

        $this->actingAs($this->admin())->post(route('admin.premium-plans.toggle', $plan))
            ->assertRedirect();
        $this->assertFalse((bool) $plan->fresh()->is_active);
    }

    public function test_premium_request_flow_pending_to_approved_and_visible(): void
    {
        $madrasah = $this->makeMadrasah(['latitude' => 24.7539, 'longitude' => 90.4071]);
        $rep = $this->makeRep($madrasah);
        $plan = $this->homepagePlan();

        // Rep requests premium for their own madrasah.
        $this->actingAs($rep)->post(route('rep.premium-requests.store', $madrasah), [
            'premium_plan_id' => $plan->id,
            'payment_method' => 'bkash',
            'trx_id' => 'BK123456789',
        ])->assertRedirect(route('rep.dashboard', ['madrasah' => $madrasah->id]));

        $request = PremiumRequest::firstOrFail();
        $this->assertSame('pending', $request->status);
        $this->assertNull($request->expires_at);

        // Pending: no premium section on the homepage. (The madrasah
        // name can still appear in the map marker JSON — verified
        // madrasahs with coordinates always get a pin — and the
        // success flash also mentions premium, so assert on the
        // section heading, not the bare word.)
        $this->get(route('home'))->assertOk()->assertDontSee('প্রিমিয়াম মাদ্রাসা');

        // Admin approves after verifying the payment by hand.
        $this->approveRequest($request);
        $this->assertSame(2000, $request->fresh()->price_bdt);
        $this->assertNotNull($request->fresh()->expires_at);

        // Approved: visible on the homepage with the premium badge.
        $this->get(route('home'))->assertOk()
            ->assertSee($madrasah->displayName())
            ->assertSee('প্রিমিয়াম');

        // Profile also carries the badge.
        $this->get(route('madrasahs.show', $madrasah->slug))->assertOk()
            ->assertSee('প্রিমিয়াম');

        // Gold map pin flag is set on the marker.
        $this->assertTrue($madrasah->fresh()->mapMarker()['premium']);
    }

    public function test_expired_premium_is_not_visible(): void
    {
        $madrasah = $this->makeMadrasah();
        $request = $this->activePremium($madrasah, $this->homepagePlan());
        $this->get(route('home'))->assertOk()->assertSee($madrasah->displayName());

        $request->update(['expires_at' => now()->subDay()]);
        $this->assertFalse($madrasah->fresh()->isPremium());
        $this->get(route('home'))->assertOk()->assertDontSee($madrasah->displayName());
    }

    public function test_fourth_active_premium_approval_is_blocked(): void
    {
        $plan = $this->homepagePlan();

        for ($i = 1; $i <= 3; $i++) {
            $madrasah = $this->makeMadrasah([
                'name' => 'Filled Madrasah '.$i,
                'name_bn' => 'ভরা মাদ্রাসা '.$i,
                'slug' => 'filled-madrasah-'.$i.'-'.uniqid(),
            ]);
            $this->activePremium($madrasah, $plan);
        }
        $this->assertSame(3, PremiumRequest::active()->count());

        $fourth = $this->makeMadrasah([
            'name' => 'Fourth Madrasah',
            'name_bn' => 'চতুর্থ মাদ্রাসা',
            'slug' => 'fourth-madrasah-'.uniqid(),
        ]);
        $request = PremiumRequest::create([
            'madrasah_id' => $fourth->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $this->admin()->id,
            'status' => 'pending',
            'payment_method' => 'nagad',
            'trx_id' => 'NG987654321',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.premium-requests.approve', $request))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('pending', $request->fresh()->status);
        $this->get(route('home'))->assertOk()->assertDontSee('চতুর্থ মাদ্রাসা');
    }

    public function test_non_verified_madrasah_cannot_go_premium(): void
    {
        $madrasah = $this->makeMadrasah(['verified' => false]);
        $rep = $this->makeRep($madrasah);
        $plan = $this->homepagePlan();

        $this->actingAs($rep)->post(route('rep.premium-requests.store', $madrasah), [
            'premium_plan_id' => $plan->id,
            'payment_method' => 'bkash',
            'trx_id' => 'BK111111111',
        ])->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(0, PremiumRequest::count());
    }

    public function test_rep_cannot_request_premium_for_others_madrasah(): void
    {
        $own = $this->makeMadrasah();
        $other = $this->makeMadrasah([
            'name' => 'Other Madrasah',
            'name_bn' => 'অন্য মাদ্রাসা',
            'slug' => 'other-madrasah-'.uniqid(),
        ]);
        $rep = $this->makeRep($own);

        $this->actingAs($rep)->get(route('rep.premium-requests.create', $other))
            ->assertForbidden();
        $this->actingAs($rep)->post(route('rep.premium-requests.store', $other), [
            'premium_plan_id' => $this->homepagePlan()->id,
            'payment_method' => 'bkash',
            'trx_id' => 'BK222222222',
        ])->assertForbidden();
        $this->assertSame(0, PremiumRequest::count());
    }

    public function test_rejected_request_changes_nothing(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $plan = $this->homepagePlan();

        $this->actingAs($rep)->post(route('rep.premium-requests.store', $madrasah), [
            'premium_plan_id' => $plan->id,
            'payment_method' => 'bkash',
            'trx_id' => 'BK333333333',
        ]);
        $request = PremiumRequest::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.premium-requests.reject', $request), ['admin_notes' => 'পেমেন্ট মেলেনি।'])
            ->assertRedirect();
        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertFalse($madrasah->fresh()->isPremium());
        $this->get(route('home'))->assertOk()->assertDontSee($madrasah->displayName());
    }

    public function test_trx_id_is_required_when_payment_method_given(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.premium-requests.store', $madrasah), [
            'premium_plan_id' => $this->homepagePlan()->id,
            'payment_method' => 'bkash',
        ])->assertSessionHasErrors('trx_id');
        $this->assertSame(0, PremiumRequest::count());

        // Bad characters in trx_id are rejected.
        $this->actingAs($rep)->post(route('rep.premium-requests.store', $madrasah), [
            'premium_plan_id' => $this->homepagePlan()->id,
            'payment_method' => 'bkash',
            'trx_id' => 'BK 123 / bad',
        ])->assertSessionHasErrors('trx_id');
        $this->assertSame(0, PremiumRequest::count());
    }

    public function test_listing_top_premium_shows_on_listing_page(): void
    {
        $madrasah = $this->makeMadrasah();
        $listingPlan = PremiumPlan::where('placement', 'listing')->firstOrFail();
        $this->activePremium($madrasah, $listingPlan);

        $this->get(route('madrasahs.index'))->assertOk()
            ->assertSee($madrasah->displayName())
            ->assertSee('প্রিমিয়াম');
    }

    public function test_rep_premium_form_offers_free_map_pin_option(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->get(route('rep.premium-requests.create', $madrasah))
            ->assertOk()
            ->assertSee('ম্যাপে সোনালি পিন (অ্যাড-অন)')
            ->assertSee('ফ্রি')
            ->assertSee('ম্যাপে সোনালি পিন ফ্রি');
    }

    public function test_map_pin_request_needs_no_payment_and_approval_gives_gold_pin(): void
    {
        $madrasah = $this->makeMadrasah(['latitude' => 24.7539, 'longitude' => 90.4071]);
        $rep = $this->makeRep($madrasah);
        $plan = $this->mapPlan();

        // No pin yet: no active premium at all.
        $this->assertFalse($madrasah->fresh()->mapMarker()['premium']);
        $this->assertSame(0, Premium::activeRequests('map')->count());

        // Rep requests the map pin with NO payment fields at all.
        $this->actingAs($rep)->post(route('rep.premium-requests.store', $madrasah), [
            'premium_plan_id' => $plan->id,
        ])->assertRedirect(route('rep.dashboard', ['madrasah' => $madrasah->id]));

        $request = PremiumRequest::firstOrFail();
        $this->assertSame('pending', $request->status);
        $this->assertNull($request->payment_method);
        $this->assertNull($request->trx_id);

        // A second map request while one is pending is blocked.
        $this->actingAs($rep)->post(route('rep.premium-requests.store', $madrasah), [
            'premium_plan_id' => $plan->id,
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame(1, PremiumRequest::count());

        // Pending: still no gold pin.
        $this->assertFalse($madrasah->fresh()->mapMarker()['premium']);

        // Admin approves without any payment to verify.
        $this->approveRequest($request);
        $this->assertSame(0, $request->fresh()->price_bdt);
        $this->assertNotNull($request->fresh()->expires_at);

        // Approved: the madrasah is in the active map requests and
        // its map pin is gold. It takes no homepage/listing slot.
        $this->assertTrue(Premium::activeRequests('map')->contains('madrasah_id', $madrasah->id));
        $this->assertTrue($madrasah->fresh()->mapMarker()['premium']);
        $this->assertSame(0, Premium::activeRequests('homepage')->count());
    }

    public function test_fourth_map_pin_approval_is_blocked(): void
    {
        $plan = $this->mapPlan();

        for ($i = 1; $i <= 3; $i++) {
            $madrasah = $this->makeMadrasah([
                'name' => 'Pinned Madrasah '.$i,
                'name_bn' => 'পিন করা মাদ্রাসা '.$i,
                'slug' => 'pinned-madrasah-'.$i.'-'.uniqid(),
            ]);
            $this->activePremium($madrasah, $plan);
        }
        $this->assertSame(3, Premium::activeRequests('map')->count());

        $fourth = $this->makeMadrasah([
            'name' => 'Fourth Pinned Madrasah',
            'name_bn' => 'চতুর্থ পিন করা মাদ্রাসা',
            'slug' => 'fourth-pinned-madrasah-'.uniqid(),
        ]);
        $request = PremiumRequest::create([
            'madrasah_id' => $fourth->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $this->admin()->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.premium-requests.approve', $request))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('pending', $request->fresh()->status);
        $this->assertSame(3, Premium::activeRequests('map')->count());
    }

    public function test_district_top_premium_shows_on_district_page(): void
    {
        $madrasah = $this->makeMadrasah();
        $districtPlan = PremiumPlan::where('placement', 'district')->firstOrFail();
        $this->activePremium($madrasah, $districtPlan);

        $this->get(route('districts.show', $this->district()->slug))->assertOk()
            ->assertSee($madrasah->displayName())
            ->assertSee('প্রিমিয়াম');
    }
}
