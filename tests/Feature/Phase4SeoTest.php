<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /** Decode every JSON-LD block in the response HTML (each must be valid JSON). */
    protected function jsonLdBlocks(string $html): array
    {
        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
        $blocks = [];
        foreach ($matches[1] as $json) {
            $decoded = json_decode(trim($json), true);
            $this->assertNotNull($decoded, 'Every JSON-LD block must be valid JSON');
            $blocks[] = $decoded;
        }

        return $blocks;
    }

    /** Find the BreadcrumbList block (fails the test when there is none). */
    protected function breadcrumb(string $html): array
    {
        foreach ($this->jsonLdBlocks($html) as $block) {
            if (($block['@type'] ?? null) === 'BreadcrumbList') {
                return $block;
            }
        }
        $this->fail('No BreadcrumbList JSON-LD found on the page');
    }

    public function test_profile_breadcrumb_with_upazila(): void
    {
        $response = $this->get('/madrasahs/hathazari-madrasah');
        $response->assertOk();

        $items = $this->breadcrumb($response->getContent())['itemListElement'];
        $this->assertCount(4, $items);
        $this->assertSame([1, 2, 3, 4], array_column($items, 'position'));
        $this->assertSame('মাদ্রাসাখোঁজ', $items[0]['name']);
        // url('/') has no trailing slash — same as the homepage canonical.
        $this->assertSame('http://localhost', $items[0]['item']);
        $this->assertSame('চট্টগ্রামের মাদ্রাসা', $items[1]['name']);
        $this->assertSame('http://localhost/jela/chattogram', $items[1]['item']);
        $this->assertSame('হাটহাজারীর মাদ্রাসা', $items[2]['name']);
        $this->assertSame('http://localhost/upazila/chattogram-hathazari', $items[2]['item']);
        $this->assertSame('http://localhost/madrasahs/hathazari-madrasah', $items[3]['item']);
    }

    public function test_profile_breadcrumb_without_upazila_skips_that_crumb(): void
    {
        // Lalbagh (Dhaka) has no upazila — thanas are not upazilas.
        $response = $this->get('/madrasahs/jamia-qurania-arabia-lalbagh');
        $response->assertOk();

        $items = $this->breadcrumb($response->getContent())['itemListElement'];
        $this->assertCount(3, $items);
        $this->assertSame('ঢাকার মাদ্রাসা', $items[1]['name']);
        $this->assertSame('http://localhost/jela/dhaka', $items[1]['item']);
        $this->assertSame('http://localhost/madrasahs/jamia-qurania-arabia-lalbagh', $items[2]['item']);
    }

    public function test_district_upazila_and_city_breadcrumbs(): void
    {
        $items = $this->breadcrumb($this->get('/jela/mymensingh')->assertOk()->getContent())['itemListElement'];
        $this->assertCount(2, $items);
        $this->assertSame('ময়মনসিংহের মাদ্রাসা', $items[1]['name']);
        $this->assertSame('http://localhost/jela/mymensingh', $items[1]['item']);

        $items = $this->breadcrumb($this->get('/upazila/mymensingh-fulbaria')->assertOk()->getContent())['itemListElement'];
        $this->assertCount(3, $items);
        $this->assertSame('ময়মনসিংহের মাদ্রাসা', $items[1]['name']);
        $this->assertSame('ফুলবাড়িয়ার মাদ্রাসা', $items[2]['name']);
        $this->assertSame('http://localhost/upazila/mymensingh-fulbaria', $items[2]['item']);

        $items = $this->breadcrumb($this->get('/shohor/mymensingh')->assertOk()->getContent())['itemListElement'];
        $this->assertCount(3, $items);
        $this->assertSame('ময়মনসিংহের মাদ্রাসা', $items[1]['name']);
        $this->assertSame('ময়মনসিংহ শহরের মাদ্রাসা', $items[2]['name']);
        $this->assertSame('http://localhost/shohor/mymensingh', $items[2]['item']);
    }

    public function test_listing_jobs_and_notices_breadcrumbs(): void
    {
        $items = $this->breadcrumb($this->get('/madrasahs')->assertOk()->getContent())['itemListElement'];
        $this->assertCount(2, $items);
        $this->assertSame('মাদ্রাসার তালিকা', $items[1]['name']);
        $this->assertSame('http://localhost/madrasahs', $items[1]['item']);

        // A filtered listing adds the filter as a third crumb.
        $items = $this->breadcrumb($this->get('/madrasahs?district=mymensingh')->assertOk()->getContent())['itemListElement'];
        $this->assertCount(3, $items);
        $this->assertSame('ময়মনসিংহের মাদ্রাসা', $items[2]['name']);

        $items = $this->breadcrumb($this->get('/chakri')->assertOk()->getContent())['itemListElement'];
        $this->assertCount(2, $items);
        $this->assertSame('মাদ্রাসার চাকরি', $items[1]['name']);
        $this->assertSame('http://localhost/chakri', $items[1]['item']);

        $items = $this->breadcrumb($this->get('/notices')->assertOk()->getContent())['itemListElement'];
        $this->assertCount(2, $items);
        $this->assertSame('ভর্তি বিজ্ঞপ্তি', $items[1]['name']);
        $this->assertSame('http://localhost/notices', $items[1]['item']);
    }

    public function test_og_image_and_twitter_card_on_home_and_profile(): void
    {
        foreach (['/', '/madrasahs/hathazari-madrasah'] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('property="og:image" content="http://localhost/images/logo-lockup.webp"', false);
            $response->assertSee('property="og:image:alt" content="মাদ্রাসাখোঁজ — বাংলাদেশের মাদ্রাসা এক জায়গায়"', false);
            $response->assertSee('name="twitter:card" content="summary_large_image"', false);
            $response->assertSee('name="twitter:image" content="http://localhost/images/logo-lockup.webp"', false);
            $response->assertSee('name="twitter:image:alt" content="মাদ্রাসাখোঁজ — বাংলাদেশের মাদ্রাসা এক জায়গায়"', false);
        }
    }

    public function test_header_logo_has_explicit_dimensions_and_is_not_lazy(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('/<img[^>]*src="[^"]*images\/logo-lockup\.webp"[^>]*>/', $html, $matches);
        $this->assertNotEmpty($matches, 'Header logo img must be present');
        $tag = $matches[0];
        $this->assertStringContainsString('width="1493"', $tag);
        $this->assertStringContainsString('height="640"', $tag);
        $this->assertStringContainsString('decoding="async"', $tag);
        $this->assertStringNotContainsString('loading="lazy"', $tag, 'Above-the-fold logo must not be lazy-loaded');
    }
}
