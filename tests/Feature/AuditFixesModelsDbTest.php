<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\District;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Madrasah;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use App\Models\Review;
use App\Models\Upazila;
use App\Models\User;
use App\Models\VerificationHistory;
use App\Support\Duplicates;
use App\Support\Premium;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Regression tests for the MadrasaKhoj models / DB / performance audit
 * (Fix Worker A2). Query-count tests use DB::listen so an N+1
 * regression fails loudly instead of silently slowing pages down.
 */
class AuditFixesModelsDbTest extends TestCase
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

    protected function upazila(): Upazila
    {
        return Upazila::where('district_id', $this->district()->id)->firstOrFail();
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

    /** Capture every SQL string run inside $callback. */
    protected function captureQueries(callable $callback): array
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $callback();

        return $queries;
    }

    /** Lazy per-row lookups look like `... where "table"."id" = ? limit 1`. */
    protected function lazyLookups(array $queries, string $table): array
    {
        return array_values(array_filter($queries, function ($sql) use ($table) {
            return str_contains($sql, $table)
                && str_contains($sql, '"id" = ?')
                && str_contains($sql, 'limit 1');
        }));
    }

    // --- Fix 1: homepage map markers eager-load district -------------

    public function test_homepage_eager_loads_district_for_map_markers(): void
    {
        $queries = $this->captureQueries(fn () => $this->get(route('home'))->assertOk());

        $this->assertSame([], $this->lazyLookups($queries, 'districts'),
            'Homepage must not lazy-load one district per map marker.');
        // Auditor measured 25 queries before the fix (17 district lookups).
        $this->assertLessThanOrEqual(15, count($queries),
            'Homepage ran '.count($queries).' queries.');
    }

    // --- Fix 2: upazila N+1 on public madrasah lists -----------------

    public function test_listing_eager_loads_upazila(): void
    {
        foreach (range(1, 3) as $i) {
            $this->makeMadrasah([
                'name' => 'Upazila Madrasah '.$i,
                'name_bn' => 'উপজেলা মাদ্রাসা '.$i,
                'slug' => 'upazila-madrasah-'.$i.'-'.uniqid(),
                'upazila_id' => $this->upazila()->id,
                'latitude' => 24.7 + $i * 0.01,
                'longitude' => 90.4,
            ]);
        }

        $queries = $this->captureQueries(fn () => $this->get('/madrasahs')->assertOk());

        $this->assertSame([], $this->lazyLookups($queries, 'upazilas'),
            'Listing must not lazy-load one upazila per madrasah card.');
        // Auditor measured 17 queries before the fix (7 upazila queries).
        $this->assertLessThanOrEqual(15, count($queries),
            'Listing ran '.count($queries).' queries.');
    }

    public function test_district_page_eager_loads_upazila(): void
    {
        $this->makeMadrasah([
            'name' => 'District Madrasah',
            'name_bn' => 'জেলা মাদ্রাসা',
            'slug' => 'district-madrasah-'.uniqid(),
            'upazila_id' => $this->upazila()->id,
        ]);

        $queries = $this->captureQueries(
            fn () => $this->get('/jela/mymensingh')->assertOk()
        );

        $this->assertSame([], $this->lazyLookups($queries, 'upazilas'),
            'District page must not lazy-load one upazila per madrasah card.');
    }

    // --- Fix 3: admin dashboard preview collections are capped ------

    public function test_admin_dashboard_limits_preview_collections_to_ten(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeMadrasah([
                'name' => 'Unverified '.$i,
                'name_bn' => 'অযাচাইকৃত '.$i,
                'slug' => 'unverified-'.$i.'-'.uniqid(),
                'verified' => false,
            ]);
        }

        $response = $this->actingAs($this->admin())
            ->get($this->adminUrl('/dashboard'))->assertOk();

        $this->assertCount(10, $response->viewData('unverifiedMadrasahs'));
    }

    public function test_admin_dashboard_headings_show_true_totals_not_the_capped_ten(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeMadrasah([
                'name' => 'Unverified '.$i,
                'name_bn' => 'অযাচাইকৃত '.$i,
                'slug' => 'unverified-'.$i.'-'.uniqid(),
                'verified' => false,
            ]);
        }

        $response = $this->actingAs($this->admin())
            ->get($this->adminUrl('/dashboard'))->assertOk();

        // 12 unverified exist (the 20 seeded madrasahs are all verified,
        // so the true total is 12). Numbers::count adds the টি classifier.
        $this->assertSame(12, $response->viewData('unverifiedMadrasahsCount'));
        $this->assertStringContainsString('(১২টি)', $response->getContent());
    }

    // --- Fix 4: monthly trend is one query + PHP bucketing ----------

    public function test_monthly_trend_runs_no_per_month_count_queries(): void
    {
        $queries = $this->captureQueries(function () {
            $this->actingAs($this->admin())
                ->get($this->adminUrl('/dashboard'))->assertOk();
        });

        // whereYear/whereMonth compile to strftime() on SQLite; the old
        // code ran one such count per month (6 queries).
        $strftime = array_values(array_filter(
            $queries, fn ($sql) => str_contains($sql, 'strftime')
        ));
        $this->assertSame([], $strftime, 'Monthly trend must not run per-month count queries.');
    }

    public function test_monthly_trend_still_counts_recent_madrasahs(): void
    {
        // created_at is not fillable — set it directly.
        foreach (range(1, 2) as $i) {
            $this->makeMadrasah()->forceFill(['created_at' => now()->subMonths(2)])->save();
        }

        $response = $this->actingAs($this->admin())
            ->get($this->adminUrl('/dashboard'))->assertOk();

        $trend = $response->viewData('monthlyTrend');
        $twoMonthsAgo = $trend->firstWhere(
            'label', now()->subMonths(2)->locale(app()->getLocale())->translatedFormat('M Y')
        );
        $this->assertNotNull($twoMonthsAgo);
        $this->assertGreaterThanOrEqual(2, $twoMonthsAgo['total']);
        $this->assertCount(6, $trend);
    }

    // --- Fix 5: indexes on filtered / sorted columns ----------------

    public function test_audit_indexes_exist(): void
    {
        $expected = [
            'madrasahs' => [
                'madrasahs_verified_name_bn_index',
                'madrasahs_district_id_verified_name_bn_index',
                'madrasahs_upazila_id_verified_name_bn_index',
                'madrasahs_created_at_index',
            ],
            'madrasah_jobs' => ['madrasah_jobs_status_deadline_index'],
            'premium_requests' => [
                'premium_requests_status_expires_at_index',
                'premium_requests_status_created_at_index',
            ],
            'activity_logs' => ['activity_logs_created_at_index'],
            'link_checks' => ['link_checks_status_index'],
            'madrasah_update_requests' => ['madrasah_update_requests_status_index'],
            'cover_requests' => ['cover_requests_status_index'],
            'verification_requests' => ['verification_requests_status_index'],
            'job_applications' => ['job_applications_status_index'],
        ];

        foreach ($expected as $table => $indexes) {
            foreach ($indexes as $index) {
                $this->assertTrue(Schema::hasIndex($table, $index), "Missing index {$index} on {$table}.");
            }
        }
    }

    // --- Fix 6: activeRequests() limits in SQL ----------------------

    public function test_active_requests_limits_in_sql(): void
    {
        $plan = PremiumPlan::where('placement', 'homepage')->firstOrFail();

        foreach (range(1, 5) as $i) {
            $madrasah = $this->makeMadrasah([
                'name' => 'Premium '.$i,
                'name_bn' => 'প্রিমিয়াম '.$i,
                'slug' => 'premium-'.$i.'-'.uniqid(),
            ]);
            PremiumRequest::create([
                'madrasah_id' => $madrasah->id,
                'premium_plan_id' => $plan->id,
                'user_id' => $this->admin()->id,
                'status' => 'approved',
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonth(),
            ]);
        }

        $queries = $this->captureQueries(function () use (&$requests) {
            $requests = Premium::activeRequests('homepage');
        });

        $this->assertCount(3, $requests);

        $limited = array_values(array_filter($queries, function ($sql) {
            return str_contains($sql, 'premium_requests')
                && preg_match('/limit 3/i', $sql) === 1;
        }));
        $this->assertNotEmpty($limited, 'activeRequests() must LIMIT the main query in SQL.');
    }

    // --- Fix 7: one definition of "currently premium" ---------------

    protected function makeActivePremium(Madrasah $madrasah, PremiumPlan $plan): PremiumRequest
    {
        return PremiumRequest::create([
            'madrasah_id' => $madrasah->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $this->admin()->id,
            'status' => 'approved',
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);
    }

    public function test_is_premium_requires_active_plan(): void
    {
        $madrasah = $this->makeMadrasah();
        $plan = PremiumPlan::where('placement', 'homepage')->firstOrFail();
        $this->makeActivePremium($madrasah, $plan);

        $this->assertTrue($madrasah->fresh()->isPremium());
        $this->assertNotNull(Premium::activeFor($madrasah));

        $plan->update(['is_active' => false]);

        $this->assertFalse($madrasah->fresh()->isPremium(),
            'Deactivating the plan must end the premium badge / gold pin.');
        $this->assertNull(Premium::activeFor($madrasah));
        $this->assertTrue(
            Premium::activeRequests('homepage')->where('madrasah_id', $madrasah->id)->isEmpty()
        );
    }

    public function test_max_slots_does_not_take_max_across_plans(): void
    {
        // One row per placement is the norm; if a second active plan
        // with a bigger cap ever exists, the read side must use the
        // strictest per-plan cap — never the max across plans.
        PremiumPlan::create([
            'placement' => 'homepage',
            'name' => 'Homepage Extra',
            'price_bdt' => 5000,
            'duration_days' => 30,
            'max_slots' => 5,
            'is_active' => true,
        ]);

        $this->assertSame(3, Premium::maxSlots('homepage'));
    }

    // --- Fix 8: dead code removed -----------------------------------

    public function test_dead_methods_are_removed(): void
    {
        $this->assertFalse(method_exists(Premium::class, 'isPremium'));
        $this->assertFalse(method_exists(Madrasah::class, 'activePremiumFor'));
        $this->assertFalse(method_exists(Duplicates::class, 'findForMadrasah'));
    }

    // --- Fix 9: duplicate detection matches in the DB ---------------

    public function test_find_for_row_uses_bounded_db_matching(): void
    {
        // 25 same-district rows: the old code loaded all of them (and
        // every phone row) into PHP for every check.
        foreach (range(1, 25) as $i) {
            $this->makeMadrasah([
                'name' => 'Bulk Madrasah '.$i,
                'name_bn' => 'বাল্ক মাদ্রাসা '.$i,
                'slug' => 'bulk-madrasah-'.$i.'-'.uniqid(),
                'phone' => '018000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
        }
        $this->makeMadrasah([
            'name' => 'Nakol  Madrasah',
            'name_bn' => 'নকল  মাদ্রাসা',
            'slug' => 'nakol-madrasah-'.uniqid(),
            'phone' => '01999999999',
        ]);

        $found = null;
        $queries = $this->captureQueries(function () use (&$found) {
            $found = Duplicates::findForRow([
                'name' => 'Nakol Madrasah',
                'name_bn' => 'নকল মাদ্রাসা',
                'district_id' => $this->district()->id,
                'phone' => '01722222222',
            ]);
        });

        $this->assertNotEmpty($found, 'Double-spaced name must still match.');
        $this->assertContains('name', $found[0]['reasons']);
        $this->assertLessThanOrEqual(3, count($queries), 'findForRow ran '.count($queries).' queries.');

        $madrasahQueries = array_values(array_filter(
            $queries, fn ($sql) => str_contains($sql, 'madrasahs')
        ));
        foreach ($madrasahQueries as $sql) {
            $this->assertStringContainsStringIgnoringCase('limit', $sql,
                'Candidate queries must be bounded: '.$sql);
        }
    }

    public function test_find_all_finds_same_pairs_as_before(): void
    {
        $a = $this->makeMadrasah([
            'name' => 'Nakol Madrasah',
            'name_bn' => 'নকল মাদ্রাসা',
            'slug' => 'nakol-madrasah-a-'.uniqid(),
            'phone' => '01700000001',
        ]);
        $b = $this->makeMadrasah([
            'name' => 'Nakol  Madrasah',
            'name_bn' => 'নকল  মাদ্রাসা',
            'slug' => 'nakol-madrasah-b-'.uniqid(),
            'phone' => '01700000002',
        ]);
        $dhaka = $this->district('dhaka');
        $c = $this->makeMadrasah([
            'name' => 'Completely Different',
            'name_bn' => 'সম্পূর্ণ আলাদা',
            'slug' => 'completely-different-'.uniqid(),
            'district_id' => $dhaka->id,
            'division_id' => $dhaka->division_id,
            'phone' => '01700000001',
        ]);

        $pairs = null;
        $queries = $this->captureQueries(function () use (&$pairs) {
            $pairs = Duplicates::findAll();
        });
        $pairIds = array_map(fn ($p) => [$p['a']->id, $p['b']->id], $pairs);

        $this->assertContains([$a->id, $b->id], $pairIds);
        $this->assertContains([$a->id, $c->id], $pairIds);

        // No unbounded full-table load: the driver query selects only
        // the 5 columns the check needs, and every candidate query is
        // capped at 20 rows.
        $madrasahQueries = array_values(array_filter(
            $queries, fn ($sql) => str_contains($sql, 'madrasahs')
        ));
        $this->assertNotEmpty($madrasahQueries);
        foreach ($madrasahQueries as $sql) {
            $isDriver = str_contains($sql, 'select "id", "name", "name_bn", "district_id", "phone"');
            $this->assertTrue($isDriver || str_contains(strtolower($sql), 'limit'),
                'findAll queries must be bounded: '.$sql);
        }
    }

    public function test_find_for_row_matches_bengali_digit_phone(): void
    {
        $this->makeMadrasah([
            'name' => 'Phone Madrasah',
            'name_bn' => 'ফোন মাদ্রাসা',
            'slug' => 'phone-madrasah-'.uniqid(),
            'phone' => '01700000001',
        ]);

        $found = Duplicates::findForRow([
            'name' => 'Something Else Entirely',
            'name_bn' => 'সম্পূর্ণ অন্য কিছু',
            'district_id' => $this->district('dhaka')->id,
            'phone' => '০১৭০০০০০০০১',
        ]);

        $this->assertNotEmpty($found);
        $this->assertContains('phone', $found[0]['reasons']);
    }

    // --- Fix 10: double-decide actions are guarded ------------------

    public function test_verify_madrasah_twice_second_is_blocked(): void
    {
        $madrasah = $this->makeMadrasah(['verified' => false]);

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.madrasahs.verify', $madrasah))->assertRedirect();
        $this->assertTrue($madrasah->fresh()->verified);

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.madrasahs.verify', $madrasah))
            ->assertRedirect()
            ->assertSessionHas('error', __('ui.flash.already_reviewed'));

        $this->assertSame(1, VerificationHistory::where('madrasah_id', $madrasah->id)->count(),
            'A repeat verify must not record a second history entry.');
    }

    protected function makePendingJob(Madrasah $madrasah): Job
    {
        return Job::create([
            'title' => 'হিফজ শিক্ষক আবশ্যক',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'pending',
        ]);
    }

    public function test_approve_job_twice_second_is_blocked(): void
    {
        $job = $this->makePendingJob($this->makeMadrasah());

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.jobs.approve', $job))->assertRedirect();
        $this->assertSame('approved', $job->fresh()->status);

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.jobs.approve', $job))
            ->assertRedirect()
            ->assertSessionHas('error', __('ui.flash.already_reviewed'));

        $this->assertSame(1, ActivityLog::where('action', 'job.approve')
            ->where('subject_id', $job->id)->count(),
            'A repeat approve must not log / re-notify a second time.');
    }

    public function test_reject_job_twice_second_is_blocked(): void
    {
        $job = $this->makePendingJob($this->makeMadrasah());

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.jobs.reject', $job))->assertRedirect();
        $this->assertSame('rejected', $job->fresh()->status);

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.jobs.reject', $job))
            ->assertRedirect()
            ->assertSessionHas('error', __('ui.flash.already_reviewed'));

        $this->assertSame(1, ActivityLog::where('action', 'job.reject')
            ->where('subject_id', $job->id)->count());
    }

    public function test_mark_application_reviewed_twice_second_is_blocked(): void
    {
        $job = $this->makePendingJob($this->makeMadrasah());
        $application = JobApplication::create([
            'job_id' => $job->id,
            'name' => 'আবেদনকারী',
            'phone' => '01700000000',
            'message' => 'আবেদন করছি।',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.applications.reviewed', $application))->assertRedirect();
        $this->assertSame('reviewed', $application->fresh()->status);

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.applications.reviewed', $application))
            ->assertRedirect()
            ->assertSessionHas('error', __('ui.flash.already_reviewed'));

        $this->assertSame(1, ActivityLog::where('action', 'application.reviewed')
            ->where('subject_id', $application->id)->count());
    }

    // --- Fix 11: ratings reuse the loaded reviews relation ---------

    public function test_average_rating_uses_loaded_reviews_relation(): void
    {
        $madrasah = $this->makeMadrasah();
        Review::create(['madrasah_id' => $madrasah->id, 'name' => 'A', 'rating' => 5, 'comment' => 'ভালো।', 'status' => 'approved']);
        Review::create(['madrasah_id' => $madrasah->id, 'name' => 'B', 'rating' => 3, 'comment' => 'মোটামুটি।', 'status' => 'approved']);
        Review::create(['madrasah_id' => $madrasah->id, 'name' => 'C', 'rating' => 1, 'comment' => 'খারাপ।', 'status' => 'pending']);

        $loaded = Madrasah::with('approvedReviews')->findOrFail($madrasah->id);

        $queries = $this->captureQueries(function () use ($loaded, &$avg, &$count) {
            $avg = $loaded->averageRating();
            $count = $loaded->approvedReviewsCount();
        });

        $this->assertSame(4.0, $avg);
        $this->assertSame(2, $count);
        $this->assertSame([], $queries, 'Loaded reviews must be reused, not re-queried.');
    }

    public function test_average_rating_still_queries_when_relation_not_loaded(): void
    {
        $madrasah = $this->makeMadrasah();
        Review::create(['madrasah_id' => $madrasah->id, 'name' => 'A', 'rating' => 5, 'comment' => 'ভালো।', 'status' => 'approved']);
        Review::create(['madrasah_id' => $madrasah->id, 'name' => 'B', 'rating' => 3, 'comment' => 'মোটামুটি।', 'status' => 'approved']);

        $this->assertSame(4.0, $madrasah->fresh()->averageRating());
        $this->assertSame(2, $madrasah->fresh()->approvedReviewsCount());
    }
}
