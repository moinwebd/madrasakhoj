<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Support\Numbers;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Homepage redesign (Dec 2026): hero + Bangladesh-framed map, division
 * cards with real counts, category chips, popular-district index,
 * city chips, all-districts grouped by division, redesigned footer.
 * Every link, count and the search form must survive the redesign.
 */
class HomeRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function homeHtml(): string
    {
        return $this->get('/')->assertOk()->getContent();
    }

    public function test_homepage_search_form_is_intact(): void
    {
        $html = $this->homeHtml();

        $this->assertStringContainsString('action="'.route('madrasahs.index').'"', $html);
        $this->assertStringContainsString('name="q"', $html);
        $this->assertStringContainsString('name="district"', $html);
        $this->assertStringContainsString('type="submit"', $html);
        $this->assertStringContainsString('role="search"', $html);
    }

    public function test_homepage_shows_real_counts(): void
    {
        $html = $this->homeHtml();

        // 20 verified madrasahs, 64 districts, 8 divisions (seeded).
        $this->assertStringContainsString(Numbers::count(20), $html);
        $this->assertStringContainsString(Numbers::format(64), $html);
        $this->assertStringContainsString(Numbers::format(8), $html);
    }

    public function test_homepage_links_all_eight_divisions(): void
    {
        $html = $this->homeHtml();

        $this->assertEquals(8, Division::count());
        foreach (Division::all() as $division) {
            $this->assertStringContainsString(
                route('madrasahs.index', ['division' => $division->slug]),
                $html,
                "Division {$division->slug} must link from the homepage",
            );
            $this->assertStringContainsString($division->displayName(), $html);
        }
    }

    public function test_homepage_links_all_sixty_four_districts(): void
    {
        $html = $this->homeHtml();

        $this->assertEquals(64, District::count());
        foreach (District::all() as $district) {
            $this->assertStringContainsString(
                route('districts.show', $district->slug),
                $html,
                "District {$district->slug} must link from the homepage",
            );
        }
    }

    public function test_homepage_links_all_cities_and_types(): void
    {
        $html = $this->homeHtml();

        $this->assertEquals(12, City::count());
        foreach (City::all() as $city) {
            $this->assertStringContainsString(route('cities.show', $city->slug), $html);
        }
        foreach (array_keys(\App\Models\Madrasah::TYPES) as $type) {
            $this->assertStringContainsString(
                route('madrasahs.index', ['type' => $type]),
                $html,
                "Type {$type} must link from the homepage",
            );
        }
    }

    public function test_homepage_map_is_framed_on_bangladesh(): void
    {
        $html = $this->homeHtml();

        $this->assertStringContainsString('id="map-home"', $html);
        $this->assertStringContainsString('data-frame="bangladesh"', $html);
    }

    public function test_homepage_footer_links_are_present(): void
    {
        $html = $this->homeHtml();

        foreach (['madrasahs.index', 'jobs.index', 'notices.index', 'favorites.index', 'submissions.create', 'rep.register', 'login'] as $route) {
            $this->assertStringContainsString(route($route), $html, "Footer must link to {$route}");
        }
    }

    public function test_homepage_json_ld_and_canonical_survive(): void
    {
        $html = $this->homeHtml();

        $this->assertStringContainsString('"@type":"WebSite"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'">', $html);
    }
}
