<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Footer redesign (Moin, 11 Dec 2026): compact 4-column desktop
 * layout (brand / explore in two sub-columns / contact / at a
 * glance), tablet 2 columns, mobile 1 column. Every pre-existing
 * link is preserved; no social account is invented — the site has
 * none, so the fourth column carries real coverage info instead.
 */
class FooterTest extends TestCase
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

    /** The <footer>…</footer> slice of a page, for footer-only asserts. */
    protected function footerHtml(string $html): string
    {
        $start = strpos($html, '<footer');
        $end = strpos($html, '</footer>', $start);

        $this->assertNotFalse($start, 'Page must contain a footer');
        $this->assertNotFalse($end, 'Footer must be closed');

        return substr($html, $start, $end - $start);
    }

    public function test_footer_contains_every_pre_existing_link_as_guest(): void
    {
        $footer = $this->footerHtml(
            $this->get(route('home'))->assertOk()->getContent()
        );

        // All nine links from the old single-column footer, same URLs.
        foreach (['/madrasahs', '/chakri', '/notices', '/pochondo', '/joma', '/about', '/privacy-policy', '/nibondhon', '/login'] as $href) {
            $this->assertStringContainsString('href="http://localhost'.$href.'"', $footer);
        }

        // Bottom bar: site name + all-madrasahs link, untouched.
        $this->assertStringContainsString('মাদ্রাসাখোঁজ — madrasakhoj.com', $footer);
        $this->assertStringContainsString('href="http://localhost/madrasahs"', $footer);
    }

    public function test_footer_has_two_column_quick_links_and_four_columns(): void
    {
        $footer = $this->footerHtml(
            $this->get(route('home'))->assertOk()->getContent()
        );

        // Desktop: 4 columns (12-col grid); tablet: 2; mobile: 1.
        $this->assertStringContainsString('sm:grid-cols-2', $footer);
        $this->assertStringContainsString('lg:grid-cols-12', $footer);

        // "Explore" is split into two sub-column lists, not one
        // long vertical list.
        $this->assertSame(2, substr_count($footer, '<ul class="space-y-2'));
        $this->assertStringContainsString('ঘুরে দেখুন', $footer);
    }

    public function test_footer_contact_and_quick_info_use_only_real_information(): void
    {
        $footer = $this->footerHtml(
            $this->get(route('home'))->assertOk()->getContent()
        );

        // Brand + platform description, unchanged.
        $this->assertStringContainsString('logo-lockup.webp', $footer);
        $this->assertStringContainsString('বাংলাদেশের মাদ্রাসার যাচাই করা তথ্য এক জায়গায়', $footer);

        // Contact: the email already published on the About page.
        $this->assertStringContainsString('href="mailto:admin@madrasakhoj.com"', $footer);

        // At a glance: real coverage from the About page.
        $this->assertStringContainsString('৬৪ জেলা · ৫০৩ উপজেলা · ১২ শহর', $footer);
        $this->assertStringContainsString('টি যাচাই করা মাদ্রাসা', $footer);

        // Only the real Facebook page is listed; no other socials.
        $this->assertStringContainsString('facebook.com/madrasakhoj.bd', $footer);
        foreach (['twitter.com', 'instagram.com', 'youtube.com', 'linkedin.com'] as $domain) {
            $this->assertStringNotContainsString($domain, $footer);
        }
    }

    public function test_footer_headings_in_english(): void
    {
        $this->switchToEnglish();

        $footer = $this->footerHtml(
            $this->get(route('home'))->assertOk()->getContent()
        );

        $this->assertStringContainsString('Explore', $footer);
        $this->assertStringContainsString('Contact', $footer);
        $this->assertStringContainsString('At a glance', $footer);
        $this->assertStringContainsString('64 districts · 503 upazilas · 12 cities', $footer);
    }

    public function test_footer_hides_register_and_login_for_logged_in_users(): void
    {
        $user = User::factory()->create();

        $footer = $this->footerHtml(
            $this->actingAs($user)->get(route('home'))->assertOk()->getContent()
        );

        $this->assertStringNotContainsString('href="http://localhost/nibondhon"', $footer);
        $this->assertStringNotContainsString('href="http://localhost/login"', $footer);

        // The other seven links stay.
        foreach (['/madrasahs', '/chakri', '/notices', '/pochondo', '/joma', '/about', '/privacy-policy'] as $href) {
            $this->assertStringContainsString('href="http://localhost'.$href.'"', $footer);
        }
    }
}
