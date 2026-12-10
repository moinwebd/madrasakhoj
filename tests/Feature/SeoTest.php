<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Madrasah;
use App\Models\Upazila;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seed_counts_include_upazilas_and_cities(): void
    {
        $this->assertEquals(503, Upazila::count());
        $this->assertEquals(12, City::count());
        $this->assertEquals(64, District::count());
        $this->assertEquals(11, Madrasah::whereNotNull('upazila_id')->count());
    }

    public function test_mymensingh_district_page_has_exact_seo_title_meta_canonical_and_h1(): void
    {
        $response = $this->get('/jela/mymensingh');
        $response->assertOk();
        $response->assertSee('<title>ময়মনসিংহের মাদ্রাসা | MadrasaKhoj</title>', false);
        $response->assertSee('ময়মনসিংহের', false);
        $response->assertSee('<h1 class="text-2xl font-semibold text-emerald-950">ময়মনসিংহের মাদ্রাসা</h1>', false);
        $response->assertSee('<link rel="canonical" href="http://localhost/jela/mymensingh">', false);
        $response->assertSee('property="og:title" content="ময়মনসিংহের মাদ্রাসা | MadrasaKhoj"', false);
        $response->assertSee('"@type":"CollectionPage"', false);
    }

    public function test_all_districts_have_unique_seo_titles(): void
    {
        $titles = District::all()->map->seoTitle();
        $this->assertEquals(64, $titles->unique()->count());
        foreach (District::all() as $district) {
            $this->get('/jela/'.$district->slug)->assertOk();
        }
    }

    public function test_upazila_page_loads_with_seo_title(): void
    {
        $response = $this->get('/upazila/mymensingh-fulbaria');
        $response->assertOk();
        $response->assertSee('<title>ফুলবাড়িয়ার মাদ্রাসা | MadrasaKhoj</title>', false);
        $response->assertSee('মারকাযুন-নূর');
        $response->assertSee('ময়মনসিংহ জেলার মাদ্রাসা', false);
        $response->assertSee('<link rel="canonical" href="http://localhost/upazila/mymensingh-fulbaria">', false);
    }

    public function test_upazila_page_with_no_madrasahs_shows_empty_state(): void
    {
        $this->get('/upazila/dhaka-savar')->assertOk()->assertSee('এখনো কোনো মাদ্রাসা যোগ হয়নি');
    }

    public function test_city_page_loads_with_seo_title(): void
    {
        $response = $this->get('/shohor/mymensingh');
        $response->assertOk();
        $response->assertSee('<title>ময়মনসিংহ শহরের মাদ্রাসা | MadrasaKhoj</title>', false);
        $response->assertSee('মারকাযুন-নূর');
        $response->assertSee('<link rel="canonical" href="http://localhost/shohor/mymensingh">', false);
    }

    public function test_all_upazila_and_city_pages_load(): void
    {
        foreach (Upazila::all() as $upazila) {
            $this->get('/upazila/'.$upazila->slug)->assertOk();
        }
        foreach (City::all() as $city) {
            $this->get('/shohor/'.$city->slug)->assertOk();
        }
    }

    public function test_homepage_links_top_districts_with_mymensingh_first(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('ময়মনসিংহের মাদ্রাসা', false);
        $response->assertSee('"@type":"WebSite"', false);
        $response->assertSee('SearchAction', false);
        $response->assertSee('<link rel="canonical" href="http://localhost">', false);
        $response->assertSee('ময়মনসিংহ শহরের মাদ্রাসা', false);

        // Mymensingh link appears before the other top-district links.
        $html = $response->getContent();
        $this->assertLessThan(
            strpos($html, 'ঢাকার মাদ্রাসা') ?: PHP_INT_MAX,
            strpos($html, 'ময়মনসিংহের মাদ্রাসা'),
        );
    }

    public function test_profile_json_ld_has_no_null_fields(): void
    {
        $response = $this->get('/madrasahs/hathazari-madrasah');
        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringNotContainsString('"telephone":null', $html);
        $this->assertStringNotContainsString('"email":null', $html);
        $this->assertStringNotContainsString('"url":null', $html);
        $this->assertStringNotContainsString('"alternateName":null', $html);
        $this->assertStringContainsString('"@type":"EducationalOrganization"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="http://localhost/madrasahs/hathazari-madrasah">', $html);
        // Upazila link is present for a madrasah with a known upazila.
        $this->assertStringContainsString('/upazila/chattogram-hathazari', $html);
    }

    public function test_profile_links_back_to_district(): void
    {
        $response = $this->get('/madrasahs/markazun-nur-madrasah');
        $response->assertOk();
        $response->assertSee('/jela/mymensingh', false);
        $response->assertSee('/upazila/mymensingh-fulbaria', false);
    }

    public function test_sitemap_contains_madrasahs_districts_upazilas_cities_and_main_pages(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml');

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $locs = [];
        foreach ($xml->url as $url) {
            $locs[] = (string) $url->loc;
        }

        $this->assertContains('http://localhost/', $locs);
        $this->assertContains('http://localhost/madrasahs', $locs);
        $this->assertContains('http://localhost/chakri', $locs);
        $this->assertContains('http://localhost/madrasahs/hathazari-madrasah', $locs);
        $this->assertContains('http://localhost/jela/mymensingh', $locs);
        $this->assertContains('http://localhost/upazila/mymensingh-fulbaria', $locs);
        $this->assertContains('http://localhost/shohor/mymensingh', $locs);

        // 3 main + 20 madrasahs + 64 districts + 503 upazilas + 12 cities
        $this->assertGreaterThanOrEqual(602, count($locs));
        $this->assertCount(count(array_unique($locs)), $locs, 'Sitemap URLs must be unique');
    }

    public function test_robots_txt_never_exposes_admin_url_and_points_to_sitemap(): void
    {
        // Static file under public/ — served directly by the web server
        // in production, not through the router, so read the file.
        // The admin panel URL must never appear in robots.txt.
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringNotContainsString('/admin', $robots);
        $this->assertStringNotContainsString(config('admin.path'), $robots);
        $this->assertStringContainsString('Sitemap: https://madrasakhoj.com/sitemap.xml', $robots);
    }

    public function test_listing_has_canonical_and_filtered_title(): void
    {
        $response = $this->get('/madrasahs');
        $response->assertOk();
        $response->assertSee('<link rel="canonical" href="http://localhost/madrasahs">', false);

        $response = $this->get('/madrasahs?district=mymensingh');
        $response->assertOk();
        $response->assertSee('<title>ময়মনসিংহের মাদ্রাসা | MadrasaKhoj</title>', false);
    }

    public function test_jobs_pages_have_meta_and_canonical(): void
    {
        $response = $this->get('/chakri');
        $response->assertOk();
        $response->assertSee('<link rel="canonical" href="http://localhost/chakri">', false);
        $response->assertSee('property="og:title" content="মাদ্রাসার চাকরি | MadrasaKhoj"', false);
    }

    public function test_bengali_genitive_helper(): void
    {
        $this->assertEquals('ময়মনসিংহের', \App\Support\Bengali::genitive('ময়মনসিংহ'));
        $this->assertEquals('ঢাকার', \App\Support\Bengali::genitive('ঢাকা'));
        $this->assertEquals('রাজশাহীর', \App\Support\Bengali::genitive('রাজশাহী'));
        $this->assertEquals('ঠাকুরগাঁওয়ের', \App\Support\Bengali::genitive('ঠাকুরগাঁও'));
        $this->assertEquals('ফুলবাড়িয়ার', \App\Support\Bengali::genitive('ফুলবাড়িয়া'));
        $this->assertEquals('৩', \App\Support\Bengali::digits(3));
    }
}
