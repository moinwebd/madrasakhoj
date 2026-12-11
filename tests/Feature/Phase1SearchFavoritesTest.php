<?php

namespace Tests\Feature;

use App\Models\Madrasah;
use App\Support\Favorites;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1SearchFavoritesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function hathazari(): Madrasah
    {
        return Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();
    }

    protected function markazunNur(): Madrasah
    {
        return Madrasah::where('slug', 'markazun-nur-madrasah')->firstOrFail();
    }

    /** Listing links are the stable identifiers in assertions. */
    protected function profileLink(Madrasah $madrasah): string
    {
        return '/madrasahs/'.$madrasah->slug;
    }

    // --- Upazila filter ---

    public function test_upazila_filter_returns_only_that_upazilas_madrasahs(): void
    {
        $response = $this->get('/madrasahs?district=chattogram&upazila=chattogram-hathazari');

        $response->assertOk()
            ->assertSee($this->profileLink($this->hathazari()), false)
            ->assertDontSee($this->profileLink($this->markazunNur()), false);
    }

    public function test_upazila_dropdown_carries_the_district_mapping_for_the_cascade(): void
    {
        // Since the 11 Dec 2026 cascade change the dropdown renders
        // ALL upazilas (the cascade JS hides the ones outside the
        // chosen district, so the list also works when the district
        // changes without a reload). What the server guarantees is
        // the mapping: each upazila option carries its own district
        // slug in data-parent, and the select declares its parent.
        $response = $this->get('/madrasahs?district=mymensingh');

        $response->assertOk()
            ->assertSee('data-cascade-parent="filter-district"', false)
            ->assertSee('data-parent="mymensingh"', false)
            ->assertSee('data-parent="chattogram"', false)
            ->assertSee('ফুলবাড়িয়া')
            ->assertSee('হাটহাজারী');
    }

    public function test_upazila_from_another_district_is_ignored(): void
    {
        // Fulbaria belongs to Mymensingh, not Chattogram — the upazila
        // filter must be ignored and the district filter must still work.
        $response = $this->get('/madrasahs?district=chattogram&upazila=mymensingh-fulbaria');

        $response->assertOk()
            ->assertSee($this->profileLink($this->hathazari()), false);
    }

    public function test_upazila_filter_without_a_district_still_works(): void
    {
        $response = $this->get('/madrasahs?upazila=mymensingh-fulbaria');

        $response->assertOk()
            ->assertSee($this->profileLink($this->markazunNur()), false)
            ->assertDontSee($this->profileLink($this->hathazari()), false);
    }

    // --- Type / gender / level filters ---

    public function test_type_gender_and_level_filters_actually_filter(): void
    {
        // Regression test (Dec 2026): $request->string() returns a
        // Stringable, which never matched in a strict in_array — so
        // these three filters silently did nothing until cast to string.
        $this->get('/madrasahs?type=qawmi')
            ->assertOk()
            ->assertSee($this->profileLink($this->hathazari()), false)
            ->assertDontSee($this->profileLink($this->markazunNur()), false);

        $this->get('/madrasahs?gender=girls')
            ->assertOk()
            ->assertSee($this->profileLink($this->markazunNur()), false)
            ->assertDontSee($this->profileLink($this->hathazari()), false);

        $this->get('/madrasahs?level=dawra')
            ->assertOk()
            ->assertSee($this->profileLink($this->hathazari()), false)
            ->assertDontSee($this->profileLink($this->markazunNur()), false);

        // An unknown type is ignored instead of emptying the list.
        // The listing is 12 per page (ordered by Bengali name), so
        // the full unfiltered list spans two pages.
        $this->get('/madrasahs?type=bogus')
            ->assertOk()
            ->assertSee($this->profileLink($this->hathazari()), false);
        $this->get('/madrasahs?type=bogus&page=2')
            ->assertOk()
            ->assertSee($this->profileLink($this->markazunNur()), false);
    }

    // --- Area (address) search ---

    public function test_area_search_matches_the_address_field(): void
    {
        // "Kahalgaon" is in Markazun-Nur's address, not in its name.
        $response = $this->get('/madrasahs?q=Kahalgaon');

        $response->assertOk()
            ->assertSee($this->profileLink($this->markazunNur()), false)
            ->assertDontSee($this->profileLink($this->hathazari()), false);
    }

    public function test_name_search_still_works(): void
    {
        $response = $this->get('/madrasahs?q=Hathazari');

        $response->assertOk()
            ->assertSee($this->profileLink($this->hathazari()), false);
    }

    // --- Favorites ---

    public function test_favorites_page_is_empty_without_a_cookie(): void
    {
        $this->get('/pochondo')
            ->assertOk()
            ->assertSee('এখনো কোনো মাদ্রাসা পছন্দ করা হয়নি');
    }

    public function test_favorite_toggle_adds_a_cookie_and_lists_on_favorites_page(): void
    {
        $madrasah = $this->hathazari();

        $toggle = $this->post(route('favorites.toggle', $madrasah->slug));

        $toggle->assertRedirect()
            ->assertCookie(Favorites::COOKIE);

        // The cookie value is the JSON list of favorite IDs, and the
        // cookie must expire in the future (a timestamp, not minutes —
        // Symfony's Cookie::create() takes a Unix timestamp).
        $this->assertSame([$madrasah->id], json_decode($toggle->getCookie(Favorites::COOKIE)->getValue(), true));
        $this->assertGreaterThan(time(), $toggle->getCookie(Favorites::COOKIE, false)->getExpiresTime());

        $this->withUnencryptedCookie(Favorites::COOKIE, $toggle->getCookie(Favorites::COOKIE, false)->getValue())
            ->get('/pochondo')
            ->assertOk()
            ->assertSee($this->profileLink($madrasah), false);
    }

    public function test_favorite_toggle_again_removes_it(): void
    {
        $madrasah = $this->hathazari();

        $toggle = $this->withCookie(Favorites::COOKIE, json_encode([$madrasah->id]))
            ->post(route('favorites.toggle', $madrasah->slug));

        $toggle->assertRedirect();
        $this->assertSame([], json_decode($toggle->getCookie(Favorites::COOKIE)->getValue(), true));

        $this->withUnencryptedCookie(Favorites::COOKIE, $toggle->getCookie(Favorites::COOKIE, false)->getValue())
            ->get('/pochondo')
            ->assertOk()
            ->assertSee('এখনো কোনো মাদ্রাসা পছন্দ করা হয়নি');
    }

    public function test_favorites_page_ignores_an_invalid_cookie(): void
    {
        $this->withUnencryptedCookie(Favorites::COOKIE, 'garbage-not-json')
            ->get('/pochondo')
            ->assertOk()
            ->assertSee('এখনো কোনো মাদ্রাসা পছন্দ করা হয়নি');
    }

    public function test_favorite_toggle_for_unknown_or_unverified_madrasah_is_404(): void
    {
        $this->post(route('favorites.toggle', 'emon-madrasah-nei'))->assertNotFound();

        $unverified = Madrasah::create([
            'name' => 'Unverified Test Madrasah',
            'slug' => 'unverified-test-madrasah',
            'type' => 'qawmi',
            'verified' => false,
        ]);

        $this->post(route('favorites.toggle', $unverified->slug))->assertNotFound();
    }

    public function test_favorite_button_includes_csrf_token(): void
    {
        $this->get('/madrasahs/hathazari-madrasah')
            ->assertOk()
            ->assertSee('পছন্দের তালিকায় যোগ করুন')
            ->assertSee('_token', false);

        $this->get('/madrasahs')
            ->assertOk()
            ->assertSee('পছন্দ করুন')
            ->assertSee('_token', false);
    }

    public function test_listing_shows_favorited_state(): void
    {
        $madrasah = $this->hathazari();

        $this->withCookie(Favorites::COOKIE, json_encode([$madrasah->id]))
            ->get('/madrasahs')
            ->assertOk()
            ->assertSee('পছন্দ করা হয়েছে');
    }

    // --- Profile details ---

    public function test_profile_shows_last_updated_date(): void
    {
        $this->get('/madrasahs/hathazari-madrasah')
            ->assertOk()
            ->assertSee('শেষ আপডেট:')
            ->assertSee($this->hathazari()->updated_at->format('d/m/Y'));
    }

    public function test_empty_departments_facilities_boards_are_not_shown(): void
    {
        $this->get('/madrasahs/hathazari-madrasah')
            ->assertOk()
            ->assertDontSee('বিভাগসমূহ')
            ->assertDontSee('শিক্ষা বোর্ড');
    }

    public function test_profile_details_show_when_present(): void
    {
        $madrasah = $this->hathazari();
        $madrasah->update([
            'departments' => 'হিফজ বিভাগ, কিতাব বিভাগ',
            'facilities' => 'আবাসিক হল, লাইব্রেরি',
            'boards' => 'বেফাকুল মাদারিসিল আরাবিয়া',
        ]);

        $this->get('/madrasahs/hathazari-madrasah')
            ->assertOk()
            ->assertSee('বিভাগসমূহ')
            ->assertSee('হিফজ বিভাগ, কিতাব বিভাগ')
            ->assertSee('সুবিধা')
            ->assertSee('আবাসিক হল, লাইব্রেরি')
            ->assertSee('শিক্ষা বোর্ড')
            ->assertSee('বেফাকুল মাদারিসিল আরাবিয়া');
    }
}
