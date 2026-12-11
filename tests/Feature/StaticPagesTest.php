<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Static pages (Moin, 11 Dec 2026): Privacy Policy + About, needed
 * for a future Google AdSense approval. Public, indexable, in both
 * languages, linked from the footer, listed in the sitemap.
 */
class StaticPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function switchToEnglish(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->post(route('locale.switch'), ['locale' => 'en'])
            ->assertRedirect();
    }

    public function test_privacy_page_returns_200_in_bengali(): void
    {
        $this->get(route('privacy.show'))
            ->assertOk()
            ->assertSee('গোপনীয়তা নীতি', false)
            ->assertSee('আমরা কী তথ্য সংগ্রহ করি', false)
            ->assertSee('সর্বশেষ হালনাগাদ: ১১ ডিসেম্বর ২০২৬', false)
            ->assertSee('admin@madrasakhoj.com', false)
            ->assertSee('ভবিষ্যতের বিজ্ঞাপন', false);
    }

    public function test_privacy_page_returns_200_in_english(): void
    {
        $this->switchToEnglish();

        $this->get(route('privacy.show'))
            ->assertOk()
            ->assertSee('Privacy Policy', false)
            ->assertSee('What data we collect', false)
            ->assertSee('Last updated: 11 December 2026', false)
            ->assertSee('Future advertising', false);
    }

    public function test_about_page_returns_200_in_bengali(): void
    {
        $this->get(route('about.show'))
            ->assertOk()
            ->assertSee('আমাদের সম্পর্কে', false)
            ->assertSee('মাদ্রাসাখোঁজ কী', false)
            ->assertSee('তথ্য কীভাবে যাচাই করা হয়', false)
            ->assertSee('MoinWeb', false);
    }

    public function test_about_page_returns_200_in_english(): void
    {
        $this->switchToEnglish();

        $this->get(route('about.show'))
            ->assertOk()
            ->assertSee('About Us', false)
            ->assertSee('What is MadrasaKhoj', false)
            ->assertSee('How information is verified', false);
    }

    public function test_footer_links_to_both_pages_from_homepage(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="http://localhost/about"', false)
            ->assertSee('href="http://localhost/privacy-policy"', false)
            ->assertSee('আমাদের সম্পর্কে', false)
            ->assertSee('গোপনীয়তা নীতি', false);
    }

    public function test_sitemap_lists_both_pages(): void
    {
        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee('http://localhost/privacy-policy', false)
            ->assertSee('http://localhost/about', false)
            ->assertSee('<lastmod>2026-12-11</lastmod>', false);
    }

    public function test_static_pages_are_not_noindex(): void
    {
        $this->get(route('privacy.show'))->assertOk()->assertDontSee('noindex');
        $this->get(route('about.show'))->assertOk()->assertDontSee('noindex');
    }
}
