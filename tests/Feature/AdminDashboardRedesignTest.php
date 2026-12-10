<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\District;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Madrasah;
use App\Models\MadrasahUpdateRequest;
use App\Models\Submission;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Support\Numbers;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardRedesignTest extends TestCase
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
        ], $overrides));
    }

    protected function makeJob(Madrasah $madrasah, string $status = 'approved'): Job
    {
        return Job::create([
            'title' => 'হিফজ শিক্ষক — '.uniqid(),
            'madrasah_id' => $madrasah->id,
            'district_id' => $this->district()->id,
            'status' => $status,
        ]);
    }

    protected function dashboardHtml(): string
    {
        return $this->actingAs($this->admin())
            ->get($this->adminUrl('/dashboard'))
            ->assertOk()
            ->getContent();
    }

    // --- Stat cards: exactly 4, with real DB counts ---

    public function test_stat_cards_show_four_real_counts(): void
    {
        $madrasah = $this->makeMadrasah();
        $this->makeJob($madrasah, 'approved');
        $this->makeJob($madrasah, 'pending');
        $this->makeJob($madrasah, 'rejected');
        JobApplication::create([
            'job_id' => $this->makeJob($madrasah, 'approved')->id,
            'name' => 'আবেদনকারী করিম',
            'phone' => '01700000001',
            'status' => 'pending',
        ]);

        $html = $this->dashboardHtml();

        // Exactly four stat cards.
        $this->assertSame(4, substr_count($html, 'stat-card'));

        // The four labels.
        foreach (['মোট মাদ্রাসা', 'যাচাইকৃত মাদ্রাসা', 'অপেক্ষমাণ আবেদন', 'মোট চাকরির বিজ্ঞপ্তি'] as $label) {
            $this->assertStringContainsString($label, $html);
        }

        // Real counts from the database (Bengali digits in bn locale).
        $this->assertStringContainsString(Numbers::format(Madrasah::count()), $html);
        $this->assertStringContainsString(Numbers::format(Madrasah::where('verified', true)->count()), $html);
        $this->assertStringContainsString(Numbers::format(JobApplication::where('status', 'pending')->count()), $html);
        // Total jobs counts every status (pending + approved + rejected).
        $this->assertStringContainsString(Numbers::format(Job::count()), $html);

        // Each card links to its page.
        $this->assertStringContainsString(route('admin.madrasahs.index'), $html);
        $this->assertStringContainsString(route('admin.verification.index'), $html);
        $this->assertStringContainsString(route('admin.jobs.index'), $html);
    }

    // --- Quick actions: all five, linking to existing admin routes ---

    public function test_quick_actions_link_to_existing_admin_routes(): void
    {
        $html = $this->dashboardHtml();

        $this->assertStringContainsString('দ্রুত কাজ', $html);

        $actions = [
            'নতুন মাদ্রাসা যোগ' => route('admin.import.create'),
            'মাদ্রাসা যাচাই' => route('admin.verification.index'),
            'আবেদন পর্যালোচনা' => '#applications',
            'চাকরির বিজ্ঞপ্তি' => route('admin.jobs.index'),
            'নোটিশ প্রকাশ' => route('admin.notices.create'),
        ];

        foreach ($actions as $label => $href) {
            $this->assertStringContainsString($label, $html);
            $this->assertStringContainsString('href="'.$href.'"', $html);
        }
    }

    // --- Pending tasks: the five rows, each with its real count ---

    public function test_pending_task_rows_show_real_counts(): void
    {
        $madrasah = $this->makeMadrasah();
        Submission::create([
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'name' => 'Pending Madrasah',
            'name_bn' => 'অপেক্ষমাণ মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
        ]);
        Submission::create([
            'kind' => 'claim',
            'status' => 'pending',
            'madrasah_id' => $madrasah->id,
            'name_bn' => $madrasah->name_bn,
            'claimant_name' => 'দাবিদার রহিম',
            'relation' => 'মুহতামিম',
            'claimant_phone' => '01700000002',
        ]);
        JobApplication::create([
            'job_id' => $this->makeJob($madrasah, 'approved')->id,
            'name' => 'আবেদনকারী করিম',
            'phone' => '01700000001',
            'status' => 'pending',
        ]);

        $html = $this->dashboardHtml();

        // Each row: its label, then its real count in the same row,
        // then a "দেখুন" link.
        $rows = [
            ['নতুন মাদ্রাসার আবেদন', Submission::pending()->where('kind', 'new_madrasah')->count()],
            ['তথ্য সংশোধনের আবেদন', MadrasahUpdateRequest::pending()->count()],
            ['প্রোফাইল দাবি', Submission::pending()->where('kind', 'claim')->count()],
            ['প্রতিনিধি অনুমোদন', VerificationRequest::pending()->count()],
            ['চাকরির আবেদন', JobApplication::where('status', 'pending')->count()],
        ];

        foreach ($rows as [$label, $count]) {
            $this->assertStringContainsString($label, $html);
            $this->assertMatchesRegularExpression(
                '/'.preg_quote($label, '/').'.*?'.preg_quote(Numbers::format($count), '/').'/s',
                $html,
                "Pending row '{$label}' must show its real count ".Numbers::format($count).'.'
            );
        }

        $this->assertStringContainsString('দেখুন', $html);
    }

    // --- Recent submissions: compact table with name, district, date, status, actions ---

    public function test_recent_submissions_table_lists_pending_submissions(): void
    {
        $submission = Submission::create([
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'name' => 'Table Test Madrasah',
            'name_bn' => 'টেবিল পরীক্ষা মাদ্রাসা',
            'type' => 'alia',
            'district_id' => $this->district()->id,
            'phone' => '01700000003',
        ]);

        $html = $this->dashboardHtml();

        // Table headers.
        foreach (['মাদ্রাসার নাম', 'জেলা', 'আবেদনের তারিখ', 'অবস্থা', 'কাজ'] as $header) {
            $this->assertStringContainsString($header, $html);
        }

        // The submission row: name, district, date, pending badge.
        $this->assertStringContainsString('টেবিল পরীক্ষা মাদ্রাসা', $html);
        $this->assertStringContainsString($this->district()->displayName(), $html);
        $this->assertStringContainsString($submission->created_at->format('d/m/Y'), $html);
        $this->assertStringContainsString('অপেক্ষমাণ', $html);

        // Approve / reject actions still work from the table.
        $this->assertStringContainsString(route('admin.submissions.approve', $submission), $html);
        $this->assertStringContainsString(route('admin.submissions.reject', $submission), $html);
    }

    // --- Recent activity: latest 8, with description, user, date and a view-all link ---

    public function test_recent_activity_lists_latest_eight_with_view_all_link(): void
    {
        // Staggered timestamps: the 12 entries must order
        // deterministically, so the latest 8 are #12 down to #5.
        for ($i = 1; $i <= 12; $i++) {
            $log = new ActivityLog([
                'user_id' => $this->admin()->id,
                'action' => 'test.action.'.$i,
                'description' => 'পরীক্ষার কার্যকলাপ '.$i,
            ]);
            $log->created_at = now()->subMinutes(12 - $i);
            $log->save();
        }

        $html = $this->dashboardHtml();

        $this->assertStringContainsString('সাম্প্রতিক কার্যকলাপ', $html);
        // Only the latest 8 of the 12 are rendered.
        $this->assertSame(8, substr_count($html, 'timeline-item'));
        $this->assertStringContainsString('পরীক্ষার কার্যকলাপ 12', $html);
        $this->assertStringContainsString('পরীক্ষার কার্যকলাপ 5', $html);
        $this->assertStringNotContainsString('পরীক্ষার কার্যকলাপ 4', $html);
        // User + date on the newest entry.
        $this->assertStringContainsString($this->admin()->name, $html);
        // "View all" goes to the existing activity-log page.
        $this->assertStringContainsString(route('admin.activity.index'), $html);
        $this->assertStringContainsString('সব লগ দেখুন', $html);
    }

    // --- Directory statistics: by type, division, district (top 8) and monthly trend ---

    public function test_directory_statistics_show_type_division_district_and_trend(): void
    {
        $html = $this->dashboardHtml();

        $this->assertStringContainsString('পরিসংখ্যান', $html);
        $this->assertStringContainsString('ধরন অনুযায়ী মাদ্রাসা', $html);
        $this->assertStringContainsString('বিভাগ অনুযায়ী মাদ্রাসা', $html);
        $this->assertStringContainsString('জেলা অনুযায়ী মাদ্রাসা', $html);
        $this->assertStringContainsString('মাসিক নিবন্ধন', $html);
        // District "view details" links to the full madrasah list.
        $this->assertStringContainsString('বিস্তারিত দেখুন', $html);
        $this->assertStringContainsString(route('admin.madrasahs.index'), $html);
        // Bars render without a JS chart library.
        $this->assertStringContainsString('bar-row', $html);
        $this->assertStringContainsString('bar-fill', $html);
    }
}
