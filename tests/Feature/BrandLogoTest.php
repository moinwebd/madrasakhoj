<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Brand lockup typography: Manrope (Latin brand line) loaded from the
 * same Google Fonts hosts as Hind Siliguri (CSP already allows them),
 * and the .logo-bengali / .logo-english classes applied to the brand
 * lockup in the public header, the footer and the admin sidebar.
 * The header logo img dimensions stay pinned by Phase4SeoTest.
 */
class BrandLogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_layout_loads_manrope_from_google_fonts(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('family=Manrope:wght@400;500;600;700;800', $html, 'Manrope must be in the Google Fonts link');
        $this->assertStringContainsString('family=Hind+Siliguri:wght@400;500;600;700', $html, 'Hind Siliguri must stay in the Google Fonts link');
    }

    public function test_header_lockup_uses_logo_classes_with_unchanged_logo_image(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Brand lockup: Bengali name primary, English domain secondary.
        $this->assertStringContainsString('<span class="logo-bengali block">মাদ্রাসাখোঁজ</span>', $html);
        $this->assertStringContainsString('<span class="logo-english block">madrasakhoj.com</span>', $html);

        // Header logo img itself is untouched (40x40, not lazy).
        preg_match('/<img[^>]*src="[^"]*images\/logo\.png"[^>]*>/', $html, $matches);
        $this->assertNotEmpty($matches, 'Header logo img must be present');
        $this->assertStringContainsString('width="40"', $matches[0]);
        $this->assertStringContainsString('height="40"', $matches[0]);
    }

    public function test_footer_lockup_uses_logo_classes(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // The same two-line lockup appears in the footer (header + footer).
        $this->assertSame(2, substr_count($html, 'class="logo-bengali block"'), 'Header and footer must both use .logo-bengali');
        $this->assertSame(2, substr_count($html, 'class="logo-english block"'), 'Header and footer must both use .logo-english');
    }

    public function test_logo_classes_are_defined_in_the_stylesheet_source(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertNotFalse($css);

        $this->assertMatchesRegularExpression("/\.logo-bengali\s*\{[^}]*font-family:\s*'Hind Siliguri'/s", $css);
        $this->assertMatchesRegularExpression("/\.logo-bengali\s*\{[^}]*font-size:\s*25px/s", $css);
        $this->assertMatchesRegularExpression("/\.logo-bengali\s*\{[^}]*font-weight:\s*700/s", $css);
        $this->assertMatchesRegularExpression("/\.logo-bengali\s*\{[^}]*color:\s*#20503c/s", $css);
        $this->assertMatchesRegularExpression("/\.logo-english\s*\{[^}]*font-family:\s*'Manrope'/s", $css);
        $this->assertMatchesRegularExpression("/\.logo-english\s*\{[^}]*font-size:\s*13px/s", $css);
        $this->assertMatchesRegularExpression("/\.logo-english\s*\{[^}]*font-weight:\s*600/s", $css);
        $this->assertMatchesRegularExpression("/\.logo-english\s*\{[^}]*color:\s*#2f6b52/s", $css);
    }

    public function test_admin_sidebar_lockup_uses_logo_bengali_and_loads_manrope(): void
    {
        $admin = User::where('email', 'admin@madrasakhoj.com')->firstOrFail();

        $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('family=Manrope:wght@400;500;600;700;800', $html, 'Admin layout must load Manrope too');
        $this->assertStringContainsString('<span class="logo-bengali block text-white">মাদ্রাসাখোঁজ</span>', $html);
    }

    public function test_site_header_lockup_has_gap_between_logo_and_name(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('class="flex shrink-0 items-center gap-4"', $html, 'Header brand link must leave a gap between the logo icon and the name');
    }

    public function test_madrasah_card_logo_has_margin_below_it(): void
    {
        $html = $this->get('/madrasahs')->assertOk()->getContent();

        // 64px logo box with clear margin below it, so it never
        // touches the badges / name underneath. Size unchanged; mb-5
        // (was mb-4) since the soothing redesign, 10 Dec 2026, gave
        // the card more breathing room.
        $this->assertStringContainsString('mb-5 flex h-16 w-16 items-center justify-center', $html);
    }

    public function test_profile_header_leaves_margin_below_the_overlapping_logo(): void
    {
        $html = $this->get('/madrasahs/hathazari-madrasah')->assertOk()->getContent();

        // Content padding clears the overlapping logo (80px mobile /
        // 112px desktop, half hanging below the cover) with 16px to
        // spare before the badges and the name. Logo sizes unchanged.
        $this->assertStringContainsString('class="p-6 pt-14 sm:pt-18"', $html);
    }
}
