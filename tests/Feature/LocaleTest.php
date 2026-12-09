<?php

namespace Tests\Feature;

use App\Models\Madrasah;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bengali + English language support. Bengali is the default; the
 * switcher is session/cookie based (POST /locale) and URLs never
 * change — no locale prefix, so SEO URLs and canonicals stay the same.
 */
class LocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_default_locale_is_bengali(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<html lang="bn">', false);
        $response->assertSee('আপনার এলাকার মাদ্রাসা খুঁজুন');
        $response->assertSee('মাদ্রাসা খুঁজুন');
        $response->assertSee('২০টি', false);
    }

    public function test_locale_switch_sets_english_and_persists_in_session_and_cookie(): void
    {
        $response = $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->post(route('locale.switch'), ['locale' => 'en']);

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'en');
        $response->assertCookie('locale', 'en');

        $home = $this->withSession(['locale' => 'en'])->get('/');
        $home->assertOk();
        $home->assertSee('<html lang="en">', false);
        $home->assertSee('Find a madrasah in your area');
        $home->assertSee('Find Madrasahs');
        $home->assertDontSee('আপনার এলাকার মাদ্রাসা খুঁজুন');
    }

    public function test_locale_switch_back_to_bengali(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->post(route('locale.switch'), ['locale' => 'en'])
            ->assertRedirect();

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->post(route('locale.switch'), ['locale' => 'bn'])
            ->assertSessionHas('locale', 'bn');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $response = $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->post(route('locale.switch'), ['locale' => 'fr']);

        $response->assertSessionHasErrors('locale');

        // And an invalid locale in the session/cookie falls back to Bengali.
        $this->withSession(['locale' => 'fr'])->get('/')
            ->assertOk()
            ->assertSee('<html lang="bn">', false);
    }

    public function test_key_pages_render_in_english(): void
    {
        $madrasah = Madrasah::where('verified', true)->firstOrFail();
        $ids = Madrasah::where('verified', true)->limit(2)->pluck('id')->all();

        $pages = [
            '/' => 'Find a madrasah in your area',
            '/madrasahs' => 'Madrasah Directory',
            '/madrasahs/'.$madrasah->slug => 'District / Division',
            '/jela/mymensingh' => 'Madrasahs in Mymensingh',
            '/upazila/mymensingh-fulbaria' => 'Madrasahs in Fulbaria',
            '/shohor/mymensingh' => 'Madrasahs in Mymensingh City',
            '/chakri' => 'Madrasah Jobs',
            '/notices' => 'Admission Notices',
            '/joma' => 'Submit a New Madrasah',
            '/madrasahs/'.$madrasah->slug.'/dabi' => 'This Profile Is Mine',
            '/tulona?ids[]='.$ids[0].'&ids[]='.$ids[1] => 'Compare Madrasahs',
            '/pochondo' => 'My Favorite Madrasahs',
            '/login' => 'Admin Log In',
        ];

        foreach ($pages as $url => $englishText) {
            $this->withSession(['locale' => 'en'])->get($url)
                ->assertOk()
                ->assertSee($englishText, false);
        }
    }

    public function test_english_pages_keep_the_same_canonical_urls(): void
    {
        $this->withSession(['locale' => 'en'])->get('/jela/mymensingh')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="http://localhost/jela/mymensingh">', false)
            ->assertSee('<title>Madrasahs in Mymensingh | MadrasaKhoj</title>', false);

        $this->withSession(['locale' => 'en'])->get('/upazila/mymensingh-fulbaria')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="http://localhost/upazila/mymensingh-fulbaria">', false)
            ->assertSee('<title>Madrasahs in Fulbaria | MadrasaKhoj</title>', false);
    }

    public function test_english_profile_shows_english_name_and_labels(): void
    {
        $madrasah = Madrasah::where('verified', true)->firstOrFail();

        $response = $this->withSession(['locale' => 'en'])
            ->get('/madrasahs/'.$madrasah->slug);

        $response->assertOk();
        $response->assertSee($madrasah->name);
        $response->assertSee('District / Division');
        $response->assertSee('Write a review');
    }

    public function test_numbers_use_western_digits_in_english(): void
    {
        $this->withSession(['locale' => 'en'])->get('/')
            ->assertOk()
            ->assertSee('verified madrasahs')
            ->assertDontSee('২০টি');
    }
}
