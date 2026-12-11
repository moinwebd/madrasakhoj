<?php

namespace Tests\Feature;

use App\Mail\JobDecisionMail;
use App\Mail\NoticeDecisionMail;
use App\Mail\PremiumDecisionMail;
use App\Mail\UpdateRequestDecisionMail;
use App\Models\District;
use App\Models\Job;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\MadrasahUpdateRequest;
use App\Models\Notice;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\MadrasaKhojNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Rejection visibility for representatives (Task B, 11 Dec 2026):
 * a rep must be able to see WHY an admin rejected their premium
 * request, update request, notice or job — on their own list/detail
 * pages, in the decision notification, and in the decision mail.
 * Another rep's madrasah stays 403. The submission rejection
 * display on the pending page is unchanged.
 */
class RepRejectionVisibilityTest extends TestCase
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
            'name' => 'Test Madrasah Reject',
            'name_bn' => 'টেস্ট মাদ্রাসা বাতিল',
            'slug' => 'test-madrasah-reject-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
            'phone' => '01711111111',
        ], $overrides));
    }

    protected function makeUser(string $email): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);
    }

    protected function makeRep(Madrasah $madrasah, ?User $user = null): User
    {
        $user ??= $this->makeUser('rep-'.$madrasah->id.'-'.uniqid().'@example.com');
        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $this->admin()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }

    protected function homepagePlan(): PremiumPlan
    {
        return PremiumPlan::where('placement', 'homepage')->firstOrFail();
    }

    protected function makePremiumRequest(Madrasah $madrasah, User $rep): PremiumRequest
    {
        return PremiumRequest::create([
            'madrasah_id' => $madrasah->id,
            'premium_plan_id' => $this->homepagePlan()->id,
            'user_id' => $rep->id,
            'status' => 'pending',
            'payment_method' => 'bkash',
            'trx_id' => 'TRX'.uniqid(),
        ]);
    }

    protected function makeUpdateRequest(Madrasah $madrasah, User $rep): MadrasahUpdateRequest
    {
        return MadrasahUpdateRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $rep->id,
            'changes' => ['phone' => '01999999999'],
            'status' => 'pending',
        ]);
    }

    protected function makeNotice(Madrasah $madrasah): Notice
    {
        return Notice::create([
            'madrasah_id' => $madrasah->id,
            'title' => 'ভর্তি বিজ্ঞপ্তি',
            'body' => 'নতুন শিক্ষাবর্ষে ভর্তি চলছে।',
            'status' => 'draft',
        ]);
    }

    protected function makeJob(Madrasah $madrasah, User $rep): Job
    {
        return Job::create([
            'title' => 'হিফজ শিক্ষক আবশ্যক',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'type' => 'হিফজ শিক্ষক',
            'description' => 'অভিজ্ঞ হিফজ শিক্ষক প্রয়োজন।',
            'vacancies' => 2,
            'deadline' => now()->addMonth()->toDateString(),
            'contact' => '01711111111',
            'status' => 'pending',
            'created_by' => $rep->id,
        ]);
    }

    // --- (1) Premium requests ---

    public function test_rep_premium_index_shows_requests_with_rejection_reason(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $request = $this->makePremiumRequest($madrasah, $rep);

        $this->actingAs($this->admin())
            ->post(route('admin.premium-requests.reject', $request), ['admin_notes' => 'TrxID মিলছে না'])
            ->assertRedirect();

        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertSame('TrxID মিলছে না', $request->fresh()->admin_notes);

        $this->actingAs($rep)->get(route('rep.premium-requests.index', $madrasah))
            ->assertOk()
            ->assertSee($this->homepagePlan()->name)
            ->assertSee('বাতিল')
            ->assertSee('TrxID মিলছে না');

        // The decision notification + mail carry the reason and land
        // on the requests list, not the create form.
        \Illuminate\Support\Facades\Notification::assertSentTo(
            $rep, MadrasaKhojNotification::class,
            fn ($n) => $n->kind === 'premium_request.decided'
                && str_contains($n->body, 'TrxID মিলছে না')
                && $n->url === route('rep.premium-requests.index', $madrasah)
        );
        Mail::assertQueued(PremiumDecisionMail::class, fn ($m) => $m->premiumRequest->is($request));
    }

    public function test_rep_premium_index_forbidden_for_other_reps_madrasah(): void
    {
        $madrasah = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'test-madrasah-other-'.uniqid()]);
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->get(route('rep.premium-requests.index', $other))
            ->assertForbidden();
        // The create form still works for their own madrasah.
        $this->actingAs($rep)->get(route('rep.premium-requests.create', $madrasah))->assertOk();
    }

    // --- (2) Update requests ---

    public function test_rep_update_index_shows_requests_with_rejection_reason(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $request = $this->makeUpdateRequest($madrasah, $rep);

        $this->actingAs($this->admin())
            ->post(route('admin.update-requests.reject', $request), ['admin_notes' => 'ফোন নম্বরটি ভুল মনে হচ্ছে'])
            ->assertRedirect();

        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertSame('ফোন নম্বরটি ভুল মনে হচ্ছে', $request->fresh()->admin_notes);

        $this->actingAs($rep)->get(route('rep.update-requests.index', $madrasah))
            ->assertOk()
            ->assertSee('বাতিল')
            ->assertSee('ফোন নম্বরটি ভুল মনে হচ্ছে');

        \Illuminate\Support\Facades\Notification::assertSentTo(
            $rep, MadrasaKhojNotification::class,
            fn ($n) => $n->kind === 'update_request.decided'
                && str_contains($n->body, 'ফোন নম্বরটি ভুল মনে হচ্ছে')
                && $n->url === route('rep.update-requests.index', $madrasah)
        );
        Mail::assertQueued(UpdateRequestDecisionMail::class, fn ($m) => $m->updateRequest->is($request));
    }

    public function test_rep_update_index_forbidden_for_other_reps_madrasah(): void
    {
        $madrasah = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'test-madrasah-other-'.uniqid()]);
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->get(route('rep.update-requests.index', $other))
            ->assertForbidden();
    }

    public function test_dashboard_links_update_activity_to_the_new_index(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->makeUpdateRequest($madrasah, $rep);

        $this->actingAs($rep)->get(route('rep.dashboard', ['madrasah' => $madrasah->id]))
            ->assertOk()
            ->assertSee(route('rep.update-requests.index', $madrasah))
            ->assertSee(route('rep.premium-requests.index', $madrasah));
    }

    // --- (3) Notices ---

    public function test_notice_reject_stores_reason_notifies_rep_and_shows_on_detail(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $notice = $this->makeNotice($madrasah);

        $this->actingAs($this->admin())
            ->post(route('admin.notices.reject', $notice), ['admin_notes' => 'বানান ঠিক করে আবার পাঠান'])
            ->assertRedirect();

        $this->assertSame('rejected', $notice->fresh()->status);
        $this->assertSame('বানান ঠিক করে আবার পাঠান', $notice->fresh()->admin_notes);

        \Illuminate\Support\Facades\Notification::assertSentTo(
            $rep, MadrasaKhojNotification::class,
            fn ($n) => $n->kind === 'notice.decided'
                && str_contains($n->body, 'বানান ঠিক করে আবার পাঠান')
                && $n->url === route('rep.notices.show', [$madrasah, $notice])
        );
        Mail::assertQueued(NoticeDecisionMail::class, fn ($m) => $m->notice->is($notice));

        $this->actingAs($rep)->get(route('rep.notices.show', [$madrasah, $notice]))
            ->assertOk()
            ->assertSee('বাতিল')
            ->assertSee('বানান ঠিক করে আবার পাঠান');
        $this->actingAs($rep)->get(route('rep.notices.index', $madrasah))
            ->assertOk()
            ->assertSee('বানান ঠিক করে আবার পাঠান');
    }

    public function test_notice_publish_notifies_rep(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $notice = $this->makeNotice($madrasah);

        $this->actingAs($this->admin())
            ->post(route('admin.notices.publish', $notice))
            ->assertRedirect();

        $this->assertSame('published', $notice->fresh()->status);

        \Illuminate\Support\Facades\Notification::assertSentTo(
            $rep, MadrasaKhojNotification::class,
            fn ($n) => $n->kind === 'notice.decided'
                && $n->url === route('notices.index')
        );
        Mail::assertQueued(NoticeDecisionMail::class, fn ($m) => $m->notice->is($notice));
    }

    public function test_notice_reject_without_reason_still_notifies(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $notice = $this->makeNotice($madrasah);

        $this->actingAs($this->admin())
            ->post(route('admin.notices.reject', $notice))
            ->assertRedirect();

        $this->assertSame('rejected', $notice->fresh()->status);
        $this->assertNull($notice->fresh()->admin_notes);
        \Illuminate\Support\Facades\Notification::assertSentTo($rep, MadrasaKhojNotification::class);
    }

    // --- (4) Jobs ---

    public function test_job_reject_stores_reason_and_shows_on_rep_index(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $job = $this->makeJob($madrasah, $rep);

        $this->actingAs($this->admin())
            ->post(route('admin.jobs.reject', $job), ['admin_notes' => 'বেতন উল্লেখ করুন'])
            ->assertRedirect();

        $this->assertSame('rejected', $job->fresh()->status);
        $this->assertSame('বেতন উল্লেখ করুন', $job->fresh()->admin_notes);

        // The notification body carries the reason and lands on the
        // rep's jobs list, where the reason is shown.
        \Illuminate\Support\Facades\Notification::assertSentTo(
            $rep, MadrasaKhojNotification::class,
            fn ($n) => $n->kind === 'job.decided'
                && str_contains($n->body, 'বেতন উল্লেখ করুন')
                && $n->url === route('rep.jobs.index', $madrasah)
        );
        Mail::assertQueued(JobDecisionMail::class, fn ($m) => $m->job->is($job));

        $this->actingAs($rep)->get(route('rep.jobs.index', $madrasah))
            ->assertOk()
            ->assertSee('বাতিল')
            ->assertSee('বেতন উল্লেখ করুন');
    }

    // --- Submission rejection display (unchanged) ---

    public function test_submission_rejection_display_unchanged(): void
    {
        $user = $this->makeUser('pending-rep-'.uniqid().'@example.com');
        Submission::create([
            'kind' => 'new_madrasah',
            'status' => 'rejected',
            'user_id' => $user->id,
            'name' => 'Pending Madrasah',
            'name_bn' => 'অপেক্ষমাণ মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'admin_notes' => 'ঠিকানা অস্পষ্ট',
        ]);

        $this->actingAs($user)->get(route('rep.pending'))
            ->assertOk()
            ->assertSee('বাতিল')
            ->assertSee('ঠিকানা অস্পষ্ট');
    }
}
