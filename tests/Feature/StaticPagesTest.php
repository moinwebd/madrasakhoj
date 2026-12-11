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

    public function test_about_redesign_in_bengali(): void
    {
        $html = $this->get(route('about.show'))
            ->assertOk()
            ->getContent();

        // One h1: the new hero heading; hero eyebrow above it.
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('মাদ্রাসাখোঁজ বাংলাদেশ', $html);
        $this->assertStringContainsString('বাংলাদেশের মাদ্রাসা খুঁজুন, জানুন, যুক্ত হোন', $html);

        // All six original sections, same headings.
        foreach (['মাদ্রাসাখোঁজ কী', 'কেন এই ডিরেক্টরি', 'তথ্য কীভাবে যাচাই করা হয়', 'সাইটে যা যা করা যায়', 'কে পরিচালনা করে', 'যোগাযোগ'] as $heading) {
            $this->assertStringContainsString($heading, $html);
        }
        $this->assertSame(6, substr_count($html, '<h2'));

        // Real statistics only — 64 districts, 503 upazilas,
        // 12 cities, 20 madrasahs, 6 types.
        foreach (['৬৪', '৫০৩', '১২', '২০', '৬'] as $number) {
            $this->assertStringContainsString($number, $html);
        }

        // All six feature links point at real routes.
        foreach (['/madrasahs', '/pochondo', '/chakri', '/notices', '/joma'] as $href) {
            $this->assertStringContainsString('href="http://localhost'.$href.'"', $html);
        }

        // Contact: the admin email as a mailto link.
        $this->assertStringContainsString('href="mailto:admin@madrasakhoj.com"', $html);
    }

    public function test_about_redesign_in_english(): void
    {
        $this->switchToEnglish();

        $html = $this->get(route('about.show'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('MadrasaKhoj Bangladesh', $html);
        $this->assertStringContainsString('Find, learn about, and connect with madrasahs in Bangladesh', $html);

        foreach (['What is MadrasaKhoj', 'Why this directory', 'How information is verified', 'What you can do on the site', 'Who runs it', 'Contact'] as $heading) {
            $this->assertStringContainsString($heading, $html);
        }

        foreach (['64', '503', '12', '20', '6'] as $number) {
            $this->assertStringContainsString($number, $html);
        }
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
