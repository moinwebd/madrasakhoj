<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Job;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\Notice;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Row actions show icons, not text (Moin, 10 Dec 2026).
 *
 * "সম্পাদনা" (edit) and "মুছুন" (delete) must not appear as visible
 * button/link text in the admin tables or the representative
 * dashboard lists — a pencil icon (edit) and a trash icon (delete)
 * replace them, with aria-label + title keeping the Bengali words
 * for screen readers and hover tooltips. Page titles and menu items
 * (e.g. "মাদ্রাসা সম্পাদনা", "প্রোফাইল সম্পাদনা") keep their text.
 */
class DashboardIconActionsTest extends TestCase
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
            'name' => 'Test Madrasah Alpha',
            'name_bn' => 'টেস্ট মাদ্রাসা আলফা',
            'slug' => 'test-madrasah-alpha-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
            'phone' => '01711111111',
            'email' => 'alpha@example.com',
            'website' => 'https://alpha.example.com',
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

    protected function makeJob(Madrasah $madrasah): Job
    {
        return Job::create([
            'title' => 'হিফজ শিক্ষক আবশ্যক',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'approved',
        ]);
    }

    protected function makeNotice(Madrasah $madrasah): Notice
    {
        return Notice::create([
            'title' => 'ভর্তি পরীক্ষার তারিখ',
            'body' => 'আগামী সপ্তাহে ভর্তি পরীক্ষা হবে।',
            'madrasah_id' => $madrasah->id,
            'status' => 'draft',
        ]);
    }

    /** Pencil + trash SVGs, aria-labels, and no visible action text. */
    protected function assertIconActions(string $html): void
    {
        $this->assertStringContainsString('M17 3a2.85', $html, 'Pencil (edit) icon must be present');
        $this->assertStringContainsString('M3 6h18', $html, 'Trash (delete) icon must be present');
        $this->assertStringContainsString('aria-label="সম্পাদনা"', $html);
        $this->assertStringContainsString('aria-label="মুছুন"', $html);
        $this->assertStringNotContainsString('>সম্পাদনা</a>', $html, 'Edit must not be visible link text');
        $this->assertStringNotContainsString('>মুছুন</button>', $html, 'Delete must not be visible button text');
    }

    public function test_admin_madrasah_table_uses_icon_actions(): void
    {
        $html = $this->actingAs($this->admin())
            ->get(route('admin.madrasahs.index'))
            ->assertOk()->getContent();

        $this->assertIconActions($html);
        // The View action in the same row is an eye icon too.
        $this->assertStringContainsString('M2.062 12.348', $html, 'Eye (view) icon must be present');
        $this->assertStringContainsString('aria-label="দেখুন"', $html);
        $this->assertStringNotContainsString('>দেখুন</a>', $html, 'View must not be visible link text');
    }

    public function test_admin_jobs_index_uses_icon_view_action(): void
    {
        // The eye icon only renders for decided jobs (pending ones
        // show Approve/Reject instead), so seed an approved job.
        $madrasah = $this->makeMadrasah();
        Job::create([
            'title' => 'হিফজ শিক্ষক আবশ্যক',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'approved',
        ]);

        $html = $this->actingAs($this->admin())
            ->get(route('admin.jobs.index'))
            ->assertOk()->getContent();

        $this->assertStringContainsString('M2.062 12.348', $html, 'Eye (view) icon must be present');
        $this->assertStringContainsString('aria-label="দেখুন"', $html);
        $this->assertStringNotContainsString('>দেখুন</a>', $html, 'View must not be visible link text');
    }

    public function test_admin_premium_plans_use_icon_edit(): void
    {
        $html = $this->actingAs($this->admin())
            ->get(route('admin.premium-plans.index'))
            ->assertOk()->getContent();

        $this->assertStringContainsString('M17 3a2.85', $html, 'Pencil (edit) icon must be present');
        $this->assertStringContainsString('aria-label="সম্পাদনা"', $html);
        $this->assertStringNotContainsString('>সম্পাদনা</a>', $html, 'Edit must not be visible link text');
    }

    public function test_rep_jobs_index_uses_icon_actions(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->makeJob($madrasah);

        $html = $this->actingAs($rep)
            ->get(route('rep.jobs.index', $madrasah))
            ->assertOk()->getContent();

        $this->assertIconActions($html);
    }

    public function test_rep_notice_show_uses_icon_actions(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $notice = $this->makeNotice($madrasah);

        $html = $this->actingAs($rep)
            ->get(route('rep.notices.show', [$madrasah, $notice]))
            ->assertOk()->getContent();

        $this->assertIconActions($html);
    }
}
