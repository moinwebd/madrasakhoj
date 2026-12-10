<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Brand lockup: the full horizontal logo image (pin + Bengali wordmark +
 * madrasakhoj.com baked in, public/images/logo-lockup.webp) is the brand
 * in the public header and footer. The .logo-bengali / .logo-english
 * classes still exist in the stylesheet and are still used by the dark
 * admin sidebar (text-only lockup there — a white-background image would
 * look broken on dark emerald). The header logo img dimensions stay
 * pinned by Phase4SeoTest.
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

    public function test_header_uses_lockup_image(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertFileExists(public_path('images/logo-lockup.webp'), 'The lockup image must exist');

        // Brand lockup: the image carries the pin + Bengali wordmark +
        // madrasakhoj.com, so no HTML text spans sit beside it.
        $this->assertStringNotContainsString('<span class="logo-bengali block">মাদ্রাসাখোঁজ</span>', $html, 'Header brand is the lockup image now, not HTML text');
        $this->assertStringNotContainsString('<span class="logo-english block">madrasakhoj.com</span>', $html, 'Header brand is the lockup image now, not HTML text');

        // Lockup img: intrinsic dimensions, not lazy (above the fold).
        preg_match('/<img[^>]*src="[^"]*images\/logo-lockup\.webp"[^>]*>/', $html, $matches);
        $this->assertNotEmpty($matches, 'Header lockup img must be present');
        $this->assertStringContainsString('width="1493"', $matches[0]);
        $this->assertStringContainsString('height="640"', $matches[0]);
        $this->assertStringContainsString('decoding="async"', $matches[0]);
        $this->assertStringContainsString('alt="মাদ্রাসাখোঁজ"', $matches[0]);
        $this->assertStringNotContainsString('loading="lazy"', $matches[0], 'Above-the-fold logo must not be lazy-loaded');
        // Header logo size (Moin, 10 Dec 2026): h-12 -> h-15 on desktop.
        $this->assertStringContainsString('sm:h-15', $matches[0]);
    }

    public function test_footer_uses_lockup_image(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // The same lockup image appears in the footer (header + footer = 2
        // <img> tags; og:image + twitter:image reference it twice more).
        $this->assertSame(2, preg_match_all('/<img[^>]*images\/logo-lockup\.webp"[^>]*>/', $html), 'Header and footer must both use the lockup image');
        // Footer logo size (Moin, 10 Dec 2026): h-20.
        preg_match_all('/<img[^>]*images\/logo-lockup\.webp"[^>]*>/', $html, $imgs);
        $this->assertStringContainsString('h-20', $imgs[0][1], 'Footer lockup must be h-20');
        // No HTML text lockup remains on public pages (admin sidebar keeps it).
        $this->assertSame(0, substr_count($html, 'class="logo-bengali block"'), 'Public header/footer brand is the image now');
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

    public function test_header_brand_link_wraps_lockup_image_and_points_home(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('/<a href="http:\/\/localhost" class="shrink-0">\s*<img[^>]*images\/logo-lockup\.webp"[^>]*>/', $html, $matches);
        $this->assertNotEmpty($matches, 'Header brand link must wrap the lockup image and point home');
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
