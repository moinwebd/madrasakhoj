<?php

namespace Tests\Feature;

use App\Models\CoverRequest;
use App\Models\District;
use App\Models\Job;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\MadrasahUpdateRequest;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use App\Models\Review;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regression tests for the frontend audit fixes (Worker C).
 * Every test fetches a rendered page (or the built CSS/JS file) and
 * asserts the fixed markup / attributes / tokens.
 */
class AuditFixesFrontendTest extends TestCase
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
            'name' => 'Test Madrasah Audit',
            'name_bn' => 'টেস্ট মাদ্রাসা অডিট',
            'slug' => 'test-madrasah-audit-'.uniqid(),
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

    /** WCAG relative luminance / contrast ratio. */
    protected function contrastRatio(string $fg, string $bg): float
    {
        $lum = function (string $hex): float {
            $hex = ltrim($hex, '#');
            $channels = array_map(fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [0, 2, 4]);
            $channels = array_map(
                fn ($c) => $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4),
                $channels
            );

            return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        };
        $l1 = $lum($fg);
        $l2 = $lum($bg);

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    protected function cssToken(string $css, string $name): string
    {
        preg_match('/--color-'.preg_quote($name, '/').':\s*(#[0-9a-fA-F]{6})/', $css, $m);
        $this->assertNotEmpty($m, "CSS token --color-{$name} must exist");

        return strtolower($m[1]);
    }

    // --- Fix 1: stone tokens pass WCAG AA (4.5:1) on white and paper ---

    public function test_stone_tokens_pass_aa_on_white_and_paper(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        foreach (['stone-500', 'stone-600'] as $token) {
            $hex = $this->cssToken($css, $token);
            $this->assertGreaterThanOrEqual(4.5, $this->contrastRatio($hex, '#fdfcf7'), "{$token} ({$hex}) on warm white");
            $this->assertGreaterThanOrEqual(4.5, $this->contrastRatio($hex, '#f7f5ee'), "{$token} ({$hex}) on paper");
        }
    }

    // --- Fix 19: eyebrow uses emerald-800 (>= 4.5:1 on paper) ---

    public function test_eyebrow_passes_aa_on_paper(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('text-emerald-800', $css);

        preg_match('/\.eyebrow\s*\{[^}]*\}/s', $css, $m);
        $this->assertNotEmpty($m, '.eyebrow rule must exist');
        $this->assertStringContainsString('text-emerald-800', $m[0], 'Eyebrow must use emerald-800');
        $this->assertStringNotContainsString('text-emerald-700', $m[0]);

        $emerald800 = $this->cssToken($css, 'emerald-800');
        $this->assertGreaterThanOrEqual(4.5, $this->contrastRatio($emerald800, '#f7f5ee'), 'emerald-800 on paper');
    }

    // --- Fix 5: admin sidebar group labels use full emerald-300 ---

    public function test_admin_group_labels_use_full_emerald_300(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringNotContainsString('text-emerald-300/70', $css);

        preg_match('/\.admin-group\s*\{[^}]*\}/s', $css, $m);
        $this->assertNotEmpty($m, '.admin-group rule must exist');
        $this->assertStringContainsString('text-emerald-300', $m[0]);

        $emerald300 = $this->cssToken($css, 'emerald-300');
        $emerald950 = $this->cssToken($css, 'emerald-950');
        $this->assertGreaterThanOrEqual(4.5, $this->contrastRatio($emerald300, $emerald950), 'emerald-300 on emerald-950');
    }

    // --- Fix 2: profile cover is eager + fetchpriority high ---

    public function test_profile_cover_is_eager_with_fetchpriority_high(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('covers/audit-test.jpg', 'fake-image-bytes');
        $madrasah = $this->makeMadrasah([
            'cover_image_path' => 'covers/audit-test.jpg',
            'cover_image_width' => 1200,
            'cover_image_height' => 800,
        ]);

        $html = $this->get(route('madrasahs.show', $madrasah->slug))->assertOk()->getContent();

        preg_match('/<img[^>]*covers\/audit-test\.jpg[^>]*>/', $html, $m);
        $this->assertNotEmpty($m, 'Cover image must render');
        $this->assertStringContainsString('fetchpriority="high"', $m[0]);
        $this->assertStringNotContainsString('loading="lazy"', $m[0]);
    }

    // --- Fix 14: dead data attributes are gone ---

    public function test_dead_data_attributes_are_gone(): void
    {
        $madrasah = $this->makeMadrasah();
        $this->get(route('madrasahs.show', $madrasah->slug))
            ->assertOk()
            ->assertDontSee('data-cover-fallback', false)
            ->assertDontSee('data-unread-count', false);

        $this->actingAs($this->admin())->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-unread-count', false);
    }

    // --- Fix 3: 1.2 MB images replaced by icon-192.png ---

    public function test_layout_and_sw_use_icon_192_not_1mb_images(): void
    {
        $this->assertFileDoesNotExist(public_path('images/favicon.png'), 'favicon.png (1.21 MB) must be deleted');
        $this->assertFileExists(public_path('images/icon-192.png'));

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('images/icon-192.png', $html);
        $this->assertStringNotContainsString('images/favicon.png', $html);

        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("'/images/icon-192.png'", $sw);
        $this->assertStringNotContainsString('favicon.png', $sw);
    }

    // --- Fix 4: no text-stone-400 left in rendered pages; field placeholder is stone-600 ---

    public function test_no_stone_400_text_in_rendered_pages(): void
    {
        $this->get('/')->assertOk()->assertDontSee('text-stone-400', false);
        $this->actingAs($this->admin())->get($this->adminUrl('/dashboard'))
            ->assertOk()->assertDontSee('text-stone-400', false);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('placeholder:text-stone-600', $css);
        $this->assertStringNotContainsString('placeholder:text-stone-400', $css);
    }

    // --- Fix 8: sidebar toggles point at real aside ids ---

    public function test_admin_and_rep_sidebars_have_matching_ids(): void
    {
        $adminHtml = $this->actingAs($this->admin())->get($this->adminUrl('/dashboard'))
            ->assertOk()->getContent();
        $this->assertStringContainsString('id="admin-sidebar"', $adminHtml);
        $this->assertStringContainsString('aria-controls="admin-sidebar"', $adminHtml);

        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $repHtml = $this->actingAs($rep)->get(route('rep.madrasah.branding', $madrasah))
            ->assertOk()->getContent();
        $this->assertStringContainsString('id="rep-sidebar"', $repHtml);
        $this->assertStringContainsString('aria-controls="rep-sidebar"', $repHtml);
    }

    // --- Fix 6: file inputs have labels ---

    public function test_file_inputs_have_labels(): void
    {
        $madrasah = $this->makeMadrasah();
        $adminHtml = $this->actingAs($this->admin())->get(route('admin.madrasahs.show', $madrasah))
            ->assertOk()->getContent();
        $this->assertStringContainsString('for="cover-upload"', $adminHtml);
        $this->assertStringContainsString('id="cover-upload"', $adminHtml);
        $this->assertStringContainsString('for="logo-upload"', $adminHtml);
        $this->assertStringContainsString('id="logo-upload"', $adminHtml);

        $rep = $this->makeRep($madrasah);
        $repHtml = $this->actingAs($rep)->get(route('rep.madrasah.branding', $madrasah))
            ->assertOk()->getContent();
        $this->assertStringContainsString('for="rep-logo-upload"', $repHtml);
        $this->assertStringContainsString('id="rep-logo-upload"', $repHtml);
        $this->assertStringContainsString('for="rep-cover-upload"', $repHtml);
        $this->assertStringContainsString('id="rep-cover-upload"', $repHtml);
    }

    // --- Fix 7: reject-reason / notes inputs and bulk select have accessible names ---

    public function test_reject_reason_inputs_have_aria_labels(): void
    {
        $label = __('ui.admin.reject_reason_ph');
        $admin = $this->admin();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        Submission::create([
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'name' => 'Pending Madrasah',
            'name_bn' => 'অপেক্ষমাণ মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
        ]);
        Storage::disk('public')->put('covers/pending/audit-test.webp', 'fake-image-bytes');
        CoverRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $rep->id,
            'path' => 'covers/pending/audit-test.webp',
            'width' => 800,
            'height' => 600,
            'status' => 'pending',
            'kind' => 'cover',
        ]);
        MadrasahUpdateRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $rep->id,
            'changes' => ['phone' => '01811111111'],
            'status' => 'pending',
        ]);
        PremiumRequest::create([
            'madrasah_id' => $madrasah->id,
            'premium_plan_id' => PremiumPlan::query()->firstOrFail()->id,
            'user_id' => $rep->id,
            'status' => 'pending',
        ]);

        $pendingHtml = $this->actingAs($admin)->get(route('admin.madrasahs.pending'))
            ->assertOk()->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($pendingHtml, 'aria-label="'.$label.'"'), 'Row + bulk reject inputs need aria-labels');
        $this->assertStringContainsString('aria-label="'.__('ui.admin.bulk_choose').'"', $pendingHtml);

        $this->actingAs($admin)->get(route('admin.cover-requests.index'))
            ->assertOk()->assertSee('aria-label="'.$label.'"', false);
        $this->actingAs($admin)->get(route('admin.update-requests.index'))
            ->assertOk()->assertSee('aria-label="'.$label.'"', false);
        $this->actingAs($admin)->get(route('admin.premium-requests.index'))
            ->assertOk()->assertSee('aria-label="'.__('ui.premium.reject_note_placeholder').'"', false);

        $this->actingAs($admin)->get(route('admin.madrasahs.show', $madrasah))
            ->assertOk()->assertSee('aria-label="'.$label.'"', false);
    }

    // --- Fix 9: Twitter Card large + complete OG tags ---

    public function test_twitter_card_is_large_and_og_tags_complete(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertSee('property="og:site_name" content="MadrasaKhoj"', false)
            ->assertSee('property="og:image:width" content="1493"', false)
            ->assertSee('property="og:image:height" content="640"', false)
            ->assertSee('name="twitter:title"', false)
            ->assertSee('name="twitter:description"', false);
    }

    // --- Fix 10: auth + claim pages are noindex; compare has a canonical ---

    public function test_auth_and_claim_pages_are_noindex(): void
    {
        foreach (['/login', '/forgot-password'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('name="robots" content="noindex, nofollow"', false);
        }
        // No /register route exists (public registration is off), but
        // the view still carries the robots section if ever rendered.
        $this->assertStringContainsString(
            "@section('robots', 'noindex, nofollow')",
            file_get_contents(resource_path('views/auth/register.blade.php'))
        );

        $madrasah = $this->makeMadrasah();
        $this->get(route('claims.create', $madrasah->slug))->assertOk()
            ->assertSee('name="robots" content="noindex, nofollow"', false);
    }

    public function test_compare_page_has_canonical_and_labeled_first_header(): void
    {
        $a = $this->makeMadrasah();
        $b = $this->makeMadrasah();

        $html = $this->get(route('madrasahs.compare', ['ids' => [$a->id, $b->id]]))
            ->assertOk()->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="http://localhost/madrasahs">', $html);
        $this->assertStringContainsString('<th scope="col"><span class="sr-only">'.__('ui.compare.feature').'</span></th>', $html);
        $this->assertStringContainsString('<th scope="row"', $html);
    }

    // --- Fix 11: map uses role="region", never role="application" ---

    public function test_map_uses_region_role_not_application(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-leaflet-map', $html);
        $this->assertStringContainsString('role="region"', $html);
        $this->assertStringNotContainsString('role="application"', $html);
    }

    // --- Fix 12: theme tokens, not saturated Tailwind defaults ---

    public function test_dashboard_dots_and_map_pins_use_theme_tokens(): void
    {
        $html = $this->actingAs($this->admin())->get($this->adminUrl('/dashboard'))
            ->assertOk()->getContent();
        $this->assertStringNotContainsString('bg-amber-500', $html);
        $this->assertStringNotContainsString('bg-emerald-500', $html);

        $js = file_get_contents(resource_path('js/map.js'));
        $this->assertStringContainsString("color: '#c08a2d'", $js);
        $this->assertStringContainsString("fillColor: '#d9a94e'", $js);
        $this->assertStringNotContainsString('#92400e', $js);
        $this->assertStringNotContainsString('#f59e0b', $js);
    }

    // --- Fix 13: dead .badge base class is gone ---

    public function test_dead_badge_base_class_is_gone(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringNotContainsString(".badge {\n", $css);
        $this->assertStringContainsString('.badge-type', $css);
        $this->assertStringContainsString('.badge-rejected', $css);
    }

    // --- Fix 15: stock welcome page is deleted ---

    public function test_stock_welcome_page_is_deleted(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/welcome.blade.php'));
    }

    // --- Fix 16a: error / offline back links use .btn-primary ---

    public function test_error_and_offline_pages_use_btn_primary(): void
    {
        $this->get('/definitely-not-a-real-page')->assertNotFound()
            ->assertSee('class="btn-primary mt-6"', false);

        $this->get('/offline')->assertOk()
            ->assertSee('class="btn-primary mt-6"', false);

        $this->assertStringContainsString(
            'class="btn-primary mt-6"',
            file_get_contents(resource_path('views/errors/500.blade.php'))
        );
    }

    // --- Fix 16b: admin dashboard Recent Submissions uses .tbl ---

    public function test_admin_dashboard_recent_submissions_uses_tbl(): void
    {
        Submission::create([
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'name' => 'Pending Madrasah',
            'name_bn' => 'অপেক্ষমাণ মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
        ]);

        $html = $this->actingAs($this->admin())->get($this->adminUrl('/dashboard'))
            ->assertOk()->getContent();

        preg_match('/<section id="pending-submissions".*?<\/section>/s', $html, $m);
        $this->assertNotEmpty($m, 'Recent Submissions section must exist');
        $this->assertStringContainsString('<div class="tbl-wrap mt-4">', $m[0]);
        $this->assertStringContainsString('<table class="tbl">', $m[0]);
        $this->assertStringContainsString('<th scope="col">', $m[0]);
    }

    // --- Fix 16c: update-requests inner table wrapped in .tbl-wrap ---

    public function test_update_requests_inner_table_is_wrapped(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        MadrasahUpdateRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $rep->id,
            'changes' => ['phone' => '01811111111'],
            'status' => 'pending',
        ]);

        $html = $this->actingAs($this->admin())->get(route('admin.update-requests.index'))
            ->assertOk()->getContent();
        $this->assertStringContainsString('<div class="tbl-wrap mt-3">', $html);
    }

    // --- Fix 16d: job deadline badge uses .badge-rejected ---

    public function test_job_deadline_badge_uses_badge_rejected(): void
    {
        $madrasah = $this->makeMadrasah();
        $job = Job::create([
            'title' => 'হিফজ শিক্ষক — '.uniqid(),
            'madrasah_id' => $madrasah->id,
            'district_id' => $this->district()->id,
            'status' => 'approved',
            'deadline' => now()->addDays(3)->toDateString(),
        ]);

        $html = $this->get(route('jobs.show', $job->id))->assertOk()->getContent();
        $this->assertStringContainsString('class="badge-rejected ml-1"', $html);
        $this->assertStringNotContainsString('inline-block rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-900', $html);
    }

    // --- Fix 17: theme-color / manifest use muted tokens ---

    public function test_theme_color_uses_muted_tokens(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('name="theme-color" content="#2f6b52"', false);

        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertSame('#2f6b52', $manifest['theme_color']);
        $this->assertSame('#24503f', $manifest['background_color']);
    }

    // --- Fix 18: SW page cache keys by full URL ---

    public function test_service_worker_cache_keys_by_full_url(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringNotContainsString('ignoreSearch', $sw);
        $this->assertStringContainsString('caches.match(request)', $sw);
    }

    // --- Fix 20: rating stars use amber-900 ---

    public function test_rating_stars_use_amber_900(): void
    {
        $madrasah = $this->makeMadrasah();
        Review::create([
            'madrasah_id' => $madrasah->id,
            'name' => 'পর্যালোচক',
            'rating' => 5,
            'comment' => 'ভালো।',
            'status' => 'approved',
        ]);

        $html = $this->get(route('madrasahs.show', $madrasah->slug))->assertOk()->getContent();
        $this->assertStringContainsString('font-bold text-amber-900', $html);
        $this->assertStringNotContainsString('text-amber-600', $html);
    }

    // --- Fix 22: table header cells carry scope="col" ---

    public function test_tables_carry_scope_col(): void
    {
        Submission::create([
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'name' => 'Pending Madrasah',
            'name_bn' => 'অপেক্ষমাণ মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
        ]);

        $this->actingAs($this->admin())->get(route('admin.madrasahs.pending'))
            ->assertOk()->assertSee('<th scope="col">', false);
        $this->actingAs($this->admin())->get(route('admin.madrasahs.index'))
            ->assertOk()->assertSee('<th scope="col">', false);

        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        Job::create([
            'title' => 'হিফজ শিক্ষক — '.uniqid(),
            'madrasah_id' => $madrasah->id,
            'district_id' => $this->district()->id,
            'status' => 'pending',
        ]);
        $this->actingAs($rep)->get(route('rep.jobs.index', $madrasah))
            ->assertOk()->assertSee('<th scope="col">', false);
    }

    // --- Fix 23: premium-card decorative cover image has empty alt ---

    public function test_premium_card_decorative_image_has_empty_alt(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('covers/audit-premium.jpg', 'fake-image-bytes');
        $madrasah = $this->makeMadrasah([
            'cover_image_path' => 'covers/audit-premium.jpg',
            'cover_image_width' => 1200,
            'cover_image_height' => 800,
        ]);

        $html = view('partials.premium-card', ['madrasah' => $madrasah])->render();

        preg_match('/<a[^>]*aria-hidden="true"[^>]*>.*?<img[^>]*>/s', $html, $m);
        $this->assertNotEmpty($m, 'Decorative cover link must render');
        $this->assertStringContainsString('alt=""', $m[0]);
    }

    // --- Fix 24: unread count is computed once in the layout ---

    public function test_unread_count_is_computed_once_in_layout(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertSame(1, substr_count($layout, 'unreadNotifications()->count()'));
        $this->assertStringContainsString('$unreadCount', $layout);
    }
}
