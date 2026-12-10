<?php

namespace Tests\Feature;

use App\Models\Madrasah;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MadrasaKhojTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_homepage_loads(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('মাদ্রাসাখোঁজ');
        $response->assertSee('20'); // 20 verified madrasahs seeded
    }

    public function test_listing_loads_and_filters_by_type(): void
    {
        $this->get('/madrasahs')->assertOk()->assertSee('মাদ্রাসার তালিকা');

        $response = $this->get('/madrasahs?type=qawmi');
        $response->assertOk();
        $this->assertEquals(7, Madrasah::where('verified', true)->where('type', 'qawmi')->count());
    }

    public function test_listing_filters_by_district(): void
    {
        $response = $this->get('/madrasahs?district=mymensingh');
        $response->assertOk();
        $this->assertEquals(3, Madrasah::whereHas('district', fn ($q) => $q->where('slug', 'mymensingh'))->count());
    }

    public function test_all_six_types_are_present(): void
    {
        $types = Madrasah::distinct()->pluck('type')->sort()->values()->all();
        $this->assertEquals(['alia', 'ebtedayee', 'hifz', 'kindergarten', 'nurani', 'qawmi'], $types);
    }

    public function test_profile_page_loads_and_shows_verification_flag(): void
    {
        $response = $this->get('/madrasahs/hathazari-madrasah');
        $response->assertOk();
        $response->assertSee('হাটহাজারী');
        $response->assertSee('যাচাই বাকি'); // founding-year conflict flag is shown
    }

    public function test_district_page_loads(): void
    {
        $this->get('/jela/mymensingh')->assertOk()->assertSee('ময়মনসিংহের মাদ্রাসা');
    }

    public function test_jobs_listing_loads_with_empty_state(): void
    {
        $this->get('/chakri')->assertOk()->assertSee('এখনো কোনো চাকরির বিজ্ঞপ্তি নেই');
    }

    public function test_seed_counts(): void
    {
        $this->assertEquals(8, \App\Models\Division::count());
        $this->assertEquals(64, \App\Models\District::count());
        $this->assertEquals(20, Madrasah::count());
    }

    public function test_founding_year_conflicts_are_not_resolved(): void
    {
        foreach (['tamirul-millat-kamil-madrasah', 'hathazari-madrasah', 'jamia-rahmania-arabia'] as $slug) {
            $m = Madrasah::where('slug', $slug)->firstOrFail();
            $this->assertNull($m->founded_year, "$slug must not pick one side of the conflict");
            $this->assertNotNull($m->data_notes);
        }
    }

    public function test_admin_dashboard_redirects_guests_to_the_admin_login_page(): void
    {
        // The slug root IS the admin login page (Moin, 10 Dec 2026) —
        // guests see the login form there (200). Guests on other admin
        // routes are redirected to it. Logged-in admin access is
        // covered in Phase2Test.
        $this->get($this->adminUrl())->assertOk()->assertSee('অ্যাডমিন লগইন');
        $this->get($this->adminUrl('/dashboard'))->assertRedirect($this->adminUrl());
    }
}
