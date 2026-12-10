<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MapTest extends TestCase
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
            'name' => 'Test Madrasah Map',
            'name_bn' => 'টেস্ট মাদ্রাসা ম্যাপ',
            'slug' => 'test-madrasah-map-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
        ], $overrides));
    }

    protected function makeRep(Madrasah $madrasah): User
    {
        $user = User::factory()->create([
            'email' => 'rep-'.$madrasah->id.'@example.com',
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);
        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $this->admin()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }

    // --- Seeded coordinates ---

    public function test_seeded_coordinates_are_exactly_the_17_verified_ones(): void
    {
        $this->assertSame(17, Madrasah::whereNotNull('latitude')->whereNotNull('longitude')->count());
        $this->assertSame(3, Madrasah::whereNull('latitude')->count());

        $this->assertSame(23.717888, Madrasah::where('slug', 'jamia-qurania-arabia-lalbagh')->first()->latitude);
        $this->assertSame(90.389546, Madrasah::where('slug', 'jamia-qurania-arabia-lalbagh')->first()->longitude);
        $this->assertSame(22.504404, Madrasah::where('slug', 'hathazari-madrasah')->first()->latitude);

        // The 3 without verified coordinates stay NULL — no guessing.
        foreach (['jamia-islamia-yunusia', 'ar-rayhan-international-madrasah', 'bilchali-ebtedayee-madrasa'] as $slug) {
            $m = Madrasah::where('slug', $slug)->firstOrFail();
            $this->assertNull($m->latitude);
            $this->assertNull($m->longitude);
            $this->assertFalse($m->hasCoordinates());
            $this->assertNull($m->directionsUrl());
            $this->assertNull($m->mapMarker());
        }
    }

    public function test_directions_url_format(): void
    {
        $m = Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();

        $this->assertSame(
            'https://www.google.com/maps/dir/?api=1&destination=22.504404,91.807477',
            $m->directionsUrl()
        );
    }

    // --- Home + listing maps ---

    public function test_home_map_shows_17_markers_and_not_the_3_without_coordinates(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('data-leaflet-map', false);
        $response->assertSee('22.504404'); // Hathazari
        $response->assertSee('23.717888'); // Lalbagh
        // (The tile URL lives in the bundled JS; the CSP test below
        // covers the tile host allowance.)
        // The 3 without coordinates have no pin (and no name in the map data).
        $response->assertDontSee('ইউনুছিয়া');
        $response->assertDontSee('আর রায়হান');
        $response->assertDontSee('বিলচালি');
    }

    public function test_listing_map_follows_the_district_filter(): void
    {
        $response = $this->get('/madrasahs?district=dhaka');

        $response->assertOk();
        $response->assertSee('data-leaflet-map', false);
        $response->assertSee('23.717888'); // Lalbagh, Dhaka
        $response->assertSee('23.7575146'); // Rahmania, Dhaka
        $response->assertDontSee('22.504404'); // Hathazari is in Chattogram
    }

    public function test_unverified_madrasah_with_coordinates_gets_no_pin(): void
    {
        $this->makeMadrasah([
            'name_bn' => 'অযাচাই মাদ্রাসা পিনপরীক্ষা',
            'latitude' => 24.0,
            'longitude' => 90.0,
            'verified' => false,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('অযাচাই মাদ্রাসা পিনপরীক্ষা');
        $response->assertDontSee('24.0');
    }

    // --- Profile map ---

    public function test_profile_with_coordinates_shows_map_directions_and_geo_schema(): void
    {
        $response = $this->get('/madrasahs/hathazari-madrasah');

        $response->assertOk();
        $response->assertSee('data-leaflet-map', false);
        $response->assertSee('https://www.google.com/maps/dir/?api=1&destination=22.504404,91.807477');
        $response->assertSee('"@type":"GeoCoordinates"', false);
        $response->assertSee('22.504404');
    }

    public function test_profile_without_coordinates_shows_no_map_or_directions(): void
    {
        $response = $this->get('/madrasahs/jamia-islamia-yunusia');

        $response->assertOk();
        $response->assertDontSee('data-leaflet-map', false);
        $response->assertDontSee('maps/dir/?api=1');
        $response->assertDontSee('"@type":"GeoCoordinates"', false);
        // The name-search fallback link is still there.
        $response->assertSee('maps/search/?api=1');
    }

    // --- CSP allows OSM tiles ---

    public function test_csp_allows_openstreetmap_tiles(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $this->assertStringContainsString(
            'tile.openstreetmap.org',
            $response->headers->get('Content-Security-Policy')
        );
    }

    // --- Admin coordinates endpoint ---

    public function test_guest_is_redirected_to_login_from_coordinates_update(): void
    {
        // Guests are sent to the admin login page from admin routes
        // (Moin, 10 Dec 2026); only logged-in non-admins get a 404.
        $m = Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();

        $this->post(route('admin.madrasahs.coordinates', $m), [
            'latitude' => 22.5, 'longitude' => 91.8,
        ])->assertRedirect($this->adminUrl());
    }

    public function test_plain_user_gets_404_on_coordinates_update(): void
    {
        $m = Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->post(route('admin.madrasahs.coordinates', $m), [
                'latitude' => 22.5, 'longitude' => 91.8,
            ])->assertNotFound();
    }

    public function test_admin_can_set_and_clear_coordinates(): void
    {
        $m = Madrasah::where('slug', 'jamia-islamia-yunusia')->firstOrFail();
        $this->assertNull($m->latitude);

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.madrasahs.coordinates', $m), [
                'latitude' => 23.9722,
                'longitude' => 91.1123,
                'coordinates_source' => 'Test source',
            ])->assertRedirect();

        $m->refresh();
        $this->assertSame(23.9722, $m->latitude);
        $this->assertSame(91.1123, $m->longitude);
        $this->assertSame('Test source', $m->coordinates_source);
        $this->assertDatabaseHas('verification_histories', [
            'madrasah_id' => $m->id, 'action' => 'updated',
        ]);

        // Clearing both removes the pin again.
        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.madrasahs.coordinates', $m), [
                'latitude' => '', 'longitude' => '',
            ])->assertRedirect();

        $m->refresh();
        $this->assertNull($m->latitude);
        $this->assertNull($m->longitude);
    }

    public function test_admin_coordinates_validation_rejects_bad_values(): void
    {
        $m = Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();

        // Latitude out of range.
        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.madrasahs.coordinates', $m), [
                'latitude' => 100, 'longitude' => 91.8,
            ])->assertSessionHasErrors('latitude');

        // Half-filled pair is rejected — a pin needs both.
        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.madrasahs.coordinates', $m), [
                'latitude' => 22.5, 'longitude' => '',
            ])->assertSessionHasErrors('latitude');

        // Nothing changed.
        $this->assertSame(22.504404, $m->fresh()->latitude);
    }

    // --- Rep coordinates via update requests ---

    public function test_rep_coordinates_apply_only_after_admin_approval(): void
    {
        $m = $this->makeMadrasah();
        $rep = $this->makeRep($m);

        $this->actingAs($rep)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('rep.update-requests.store', $m), [
                'latitude' => 24.123456,
                'longitude' => 90.654321,
            ])->assertRedirect();

        // Live profile is untouched while the request is pending.
        $this->assertNull($m->fresh()->latitude);
        $this->assertDatabaseHas('madrasah_update_requests', [
            'madrasah_id' => $m->id, 'status' => 'pending',
        ]);

        $request = $m->updateRequests()->firstOrFail();
        $this->assertSame(24.123456, $request->changes['latitude']);
        $this->assertSame(90.654321, $request->changes['longitude']);

        // Admin approves → coordinates land on the profile.
        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.update-requests.approve', $request))
            ->assertRedirect();

        $this->assertSame(24.123456, $m->fresh()->latitude);
        $this->assertSame(90.654321, $m->fresh()->longitude);
    }

    public function test_rep_half_filled_coordinates_are_rejected(): void
    {
        $m = $this->makeMadrasah();
        $rep = $this->makeRep($m);

        $this->actingAs($rep)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('rep.update-requests.store', $m), [
                'latitude' => 24.123456,
            ])->assertSessionHasErrors('latitude');

        $this->assertSame(0, $m->updateRequests()->count());
    }
}
