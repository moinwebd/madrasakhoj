<?php

namespace Tests\Feature;

use App\Jobs\CheckLinksJob;
use App\Jobs\ProcessCoverImage;
use App\Mail\JobApplicationMail;
use App\Mail\NewSubmissionMail;
use App\Mail\PremiumDecisionMail;
use App\Mail\PremiumExpiryWarningMail;
use App\Mail\PremiumRequestMail;
use App\Mail\UpdateRequestDecisionMail;
use App\Models\District;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\LinkCheck;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\MadrasahUpdateRequest;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use App\Models\User;
use App\Notifications\MadrasaKhojNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Notifications + queue.
 *
 * - In-app notification created for each event type, visible only
 *   to the right user (admins see admin events, a rep sees only
 *   their own madrasah's events, other reps see nothing).
 * - Mail is QUEUED, never sent synchronously (Mail::fake +
 *   assertQueued).
 * - Heavy work is dispatched to jobs (Queue::fake assertions);
 *   the request returns immediately and never blocks on a job.
 * - Premium-expiry warnings go out once per premium, even when
 *   the command runs twice.
 */
class NotificationQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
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
            'name' => 'Test Madrasah Notify',
            'name_bn' => 'টেস্ট মাদ্রাসা নোটিফাই',
            'slug' => 'test-madrasah-notify-'.uniqid(),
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

    /** True when the user has a notification of this kind (any read state). */
    protected function hasNotification(User $user, string $kind): bool
    {
        return User::find($user->id)->notifications
            ->contains(fn ($n) => ($n->data['kind'] ?? null) === $kind);
    }

    protected function notificationCount(User $user, string $kind): int
    {
        return User::find($user->id)->notifications
            ->filter(fn ($n) => ($n->data['kind'] ?? null) === $kind)
            ->count();
    }

    protected function postWithoutCsrf(string $url, array $data = [])
    {
        return $this->withoutMiddleware(VerifyCsrfToken::class)->post($url, $data);
    }

    // --- Admin events: new submission + claim ---

    public function test_new_submission_notifies_admin_and_queues_email(): void
    {
        Mail::fake();

        $this->postWithoutCsrf(route('submissions.store'), [
            'name' => 'New Test Madrasah',
            'name_bn' => 'নতুন টেস্ট মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
        ])->assertRedirect();

        $this->assertTrue($this->hasNotification($this->admin(), 'submission.new'));

        Mail::assertQueued(NewSubmissionMail::class, function ($mail) {
            return $mail->hasTo($this->admin()->email);
        });
        Mail::assertNotSent(NewSubmissionMail::class);
    }

    public function test_claim_notifies_admin(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->postWithoutCsrf(route('claims.store', $madrasah->slug), [
            'claimant_name' => 'দাবিদার',
            'claimant_phone' => '01722222222',
            'relation' => 'মুহতামিম',
            'message' => 'এই মাদ্রাসাটি আমার।',
        ])->assertRedirect();

        $this->assertTrue($this->hasNotification($this->admin(), 'claim.new'));
    }

    // --- Reviews + job applications: admin AND own rep, never another rep ---

    public function test_review_notifies_admin_and_only_own_rep(): void
    {
        $madrasahA = $this->makeMadrasah();
        $repA = $this->makeRep($madrasahA);
        $madrasahB = $this->makeMadrasah();
        $repB = $this->makeRep($madrasahB);

        $this->postWithoutCsrf(route('reviews.store', $madrasahA->slug), [
            'name' => 'পর্যালোচক',
            'rating' => 5,
            'comment' => 'খুব ভালো মাদ্রাসা।',
        ])->assertRedirect();

        $this->assertTrue($this->hasNotification($this->admin(), 'review.new'));
        $this->assertTrue($this->hasNotification($repA, 'review.new'));
        $this->assertFalse($this->hasNotification($repB, 'review.new'));
    }

    public function test_job_application_notifies_admin_and_rep_and_queues_email(): void
    {
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $otherMadrasah = $this->makeMadrasah();
        $otherRep = $this->makeRep($otherMadrasah);

        $job = Job::create([
            'title' => 'হিফজ শিক্ষক',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'approved',
        ]);

        $this->postWithoutCsrf(route('jobs.apply', $job->id), [
            'name' => 'আবেদনকারী',
            'phone' => '01722222222',
            'message' => 'আমি আবেদন করতে চাই।',
        ])->assertRedirect();

        $this->assertSame(1, JobApplication::count());
        $this->assertTrue($this->hasNotification($this->admin(), 'job_application.new'));
        $this->assertTrue($this->hasNotification($rep, 'job_application.new'));
        $this->assertFalse($this->hasNotification($otherRep, 'job_application.new'));

        Mail::assertQueued(JobApplicationMail::class);
        Mail::assertNotSent(JobApplicationMail::class);
    }

    // --- Rep requests notify the admin; admin decisions notify the rep ---

    public function test_rep_update_request_notifies_admin_and_decision_notifies_rep(): void
    {
        Mail::fake();
        $madrasah = $this->makeMadrasah(['phone' => '01711111111']);
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('rep.update-requests.store', $madrasah), [
                'phone' => '01822222222',
                'email' => 'alpha@example.com',
                'admission_open' => '0',
                'residential' => '0',
            ])->assertRedirect();

        $this->assertTrue($this->hasNotification($this->admin(), 'update_request.new'));
        $this->assertFalse($this->hasNotification($rep, 'update_request.decided'));

        $updateRequest = MadrasahUpdateRequest::firstOrFail();

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.update-requests.approve', $updateRequest))
            ->assertRedirect();

        $this->assertTrue($this->hasNotification($rep, 'update_request.decided'));
        Mail::assertQueued(UpdateRequestDecisionMail::class, function ($mail) use ($rep) {
            return $mail->hasTo($rep->email);
        });
    }

    public function test_rep_update_request_rejection_notifies_rep(): void
    {
        $madrasah = $this->makeMadrasah(['phone' => '01711111111']);
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('rep.update-requests.store', $madrasah), [
                'phone' => '01822222222',
                'email' => 'alpha@example.com',
                'admission_open' => '0',
                'residential' => '0',
            ])->assertRedirect();

        $updateRequest = MadrasahUpdateRequest::firstOrFail();

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.update-requests.reject', $updateRequest), [
                'admin_notes' => 'তথ্য যাচাই করা যায়নি।',
            ])->assertRedirect();

        $this->assertTrue($this->hasNotification($rep, 'update_request.decided'));
        $notification = User::find($rep->id)->notifications
            ->first(fn ($n) => ($n->data['kind'] ?? null) === 'update_request.decided');
        $this->assertStringContainsString('বাতিল', $notification->data['title']);
    }

    public function test_premium_request_notifies_admin_and_decision_notifies_rep(): void
    {
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $plan = PremiumPlan::where('placement', 'homepage')->firstOrFail();

        $this->actingAs($rep)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('rep.premium-requests.store', $madrasah), [
                'premium_plan_id' => $plan->id,
                'payment_method' => 'bkash',
                'trx_id' => 'TRX123456',
            ])->assertRedirect();

        $this->assertTrue($this->hasNotification($this->admin(), 'premium_request.new'));
        Mail::assertQueued(PremiumRequestMail::class);

        $premiumRequest = PremiumRequest::firstOrFail();

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.premium-requests.approve', $premiumRequest))
            ->assertRedirect();

        $this->assertTrue($this->hasNotification($rep, 'premium_request.decided'));
        Mail::assertQueued(PremiumDecisionMail::class, function ($mail) use ($rep) {
            return $mail->hasTo($rep->email);
        });
    }

    public function test_rep_cover_upload_applies_live_and_does_not_notify_admin(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('rep.cover-requests.store', $madrasah), [
                'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
            ])->assertRedirect();

        // Direct uploads (10 Dec 2026): no pending request, no admin
        // notification — the live cover is set by the job.
        $this->assertSame(0, $madrasah->coverRequests()->pending()->count());
        $this->assertFalse($this->hasNotification($this->admin(), 'cover_request.new'));
        $this->assertNotNull($madrasah->fresh()->cover_image_path);
    }

    public function test_verification_request_notifies_admin(): void
    {
        $madrasah = $this->makeMadrasah(['verified' => false]);
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('rep.verification-requests.store', $madrasah), [
                'notes' => 'অনুগ্রহ করে যাচাই করুন।',
            ])->assertRedirect();

        $this->assertTrue($this->hasNotification($this->admin(), 'verification_request.new'));
    }

    // --- Notifications page: scoping, bell count, read state, click-through ---

    public function test_notifications_page_shows_only_own_notifications(): void
    {
        $madrasahA = $this->makeMadrasah();
        $repA = $this->makeRep($madrasahA);
        $madrasahB = $this->makeMadrasah();
        $repB = $this->makeRep($madrasahB);

        $this->postWithoutCsrf(route('reviews.store', $madrasahA->slug), [
            'name' => 'পর্যালোচক',
            'rating' => 4,
            'comment' => 'ভালো।',
        ]);

        $title = User::find($repA->id)->notifications->first()->data['title'];

        $this->actingAs($repB)->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee($title);

        $this->actingAs($repA)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($title);

        $this->actingAs($this->admin())->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($title);
    }

    public function test_bell_shows_unread_count_in_layout(): void
    {
        $admin = $this->admin();
        $admin->notify(new MadrasaKhojNotification(
            'submission.new', 'নতুন মাদ্রাসা জমা: টেস্ট', 'পরীক্ষা', route('admin.dashboard'),
        ));

        $this->actingAs($admin)->get(route('home'))
            ->assertOk()
            // The bell badge still shows the count; the (dead)
            // data-unread-count attribute is gone.
            ->assertDontSee('data-unread-count', false)
            ->assertSee('rounded-full bg-amber-400', false)
            ->assertSee(route('notifications.index'), false);
    }

    public function test_mark_all_read_clears_unread_count(): void
    {
        $admin = $this->admin();
        $admin->notify(new MadrasaKhojNotification(
            'submission.new', 'নতুন মাদ্রাসা জমা: টেস্ট', 'পরীক্ষা', route('admin.dashboard'),
        ));
        $this->assertSame(1, $admin->unreadNotifications()->count());

        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());
    }

    public function test_notification_click_marks_read_and_redirects_to_item(): void
    {
        $admin = $this->admin();
        $admin->notify(new MadrasaKhojNotification(
            'submission.new', 'নতুন মাদ্রাসা জমা: টেস্ট', 'পরীক্ষা', route('admin.dashboard'),
        ));
        $notification = $admin->notifications()->firstOrFail();

        $this->actingAs($admin)->get(route('notifications.show', $notification))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_other_users_notification_returns_404(): void
    {
        $admin = $this->admin();
        $admin->notify(new MadrasaKhojNotification(
            'submission.new', 'নতুন মাদ্রাসা জমা: টেস্ট', 'পরীক্ষা', route('admin.dashboard'),
        ));
        $notification = $admin->notifications()->firstOrFail();
        $other = $this->makeUser('other@example.com');

        $this->actingAs($other)->get(route('notifications.show', $notification))
            ->assertNotFound();
    }

    public function test_guests_cannot_open_notifications(): void
    {
        $this->get(route('notifications.index'))->assertRedirect('/login');
    }

    // --- Jobs: dispatched, never blocking ---

    public function test_admin_cover_upload_dispatches_job_and_returns_immediately(): void
    {
        Queue::fake();
        $madrasah = $this->makeMadrasah();

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.madrasahs.cover.store', $madrasah), [
                'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
            ])->assertRedirect();

        Queue::assertPushed(ProcessCoverImage::class, function ($job) use ($madrasah) {
            return $job->madrasahId === $madrasah->id && $job->mode === 'live';
        });

        // Nothing blocked on the job: no cover yet, request already done.
        $this->assertNull($madrasah->fresh()->cover_image_path);
    }

    public function test_cover_job_is_idempotent_on_retry(): void
    {
        $madrasah = $this->makeMadrasah();
        $file = UploadedFile::fake()->image('cover.jpg', 800, 600);
        $tempPath = 'covers/tmp/abc1234567';
        Storage::disk('public')->put($tempPath, $file->get());

        ProcessCoverImage::dispatch($madrasah->id, $tempPath, 'live', null, null);
        $first = $madrasah->fresh()->cover_image_path;
        $this->assertNotNull($first);
        $this->assertStringEndsWith('.webp', $first);

        // Simulate a retry after a crash before temp cleanup: the
        // same temp file is processed again — same output path,
        // no second file, no orphan.
        Storage::disk('public')->put($tempPath, $file->get());
        ProcessCoverImage::dispatch($madrasah->id, $tempPath, 'live', null, null);

        $this->assertSame($first, $madrasah->fresh()->cover_image_path);
        $this->assertCount(1, Storage::disk('public')->allFiles('covers'));
    }

    public function test_check_links_command_dispatches_job(): void
    {
        Queue::fake();

        $exit = Artisan::call('madrasakhoj:check-links');
        $this->assertSame(0, $exit);

        Queue::assertPushed(CheckLinksJob::class, fn ($job) => $job->limit === 100);
    }

    public function test_check_links_job_records_statuses(): void
    {
        Http::fake([
            'ok.example/*' => Http::response(null, 200),
            'broken.example/*' => Http::response(null, 404),
            'down.example/*' => function () {
                throw new ConnectionException('Could not connect');
            },
            '*' => Http::response(null, 404),
        ]);

        $ok = $this->makeMadrasah(['website' => 'http://ok.example/', 'slug' => 'link-ok-'.uniqid()]);
        $broken = $this->makeMadrasah(['website' => 'http://broken.example/page', 'slug' => 'link-broken-'.uniqid()]);
        $down = $this->makeMadrasah(['website' => 'http://down.example/', 'slug' => 'link-down-'.uniqid()]);

        CheckLinksJob::dispatch(100);

        $this->assertSame('ok', LinkCheck::where('madrasah_id', $ok->id)->first()->status);
        $this->assertSame('broken', LinkCheck::where('madrasah_id', $broken->id)->first()->status);
        $this->assertSame('unreachable', LinkCheck::where('madrasah_id', $down->id)->first()->status);
    }

    // --- Premium expiry: notified once, even when the command runs twice ---

    public function test_premium_expiring_command_notifies_admin_and_rep_once(): void
    {
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $plan = PremiumPlan::where('placement', 'homepage')->firstOrFail();

        $premiumRequest = PremiumRequest::create([
            'madrasah_id' => $madrasah->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $rep->id,
            'status' => 'approved',
            'payment_method' => 'bkash',
            'trx_id' => 'TRX999999',
            'price_bdt' => 2000,
            'starts_at' => now()->subDays(27),
            'expires_at' => now()->addDays(3),
        ]);

        $exit = Artisan::call('madrasakhoj:premium-expiring');
        $this->assertSame(0, $exit);

        $this->assertTrue($this->hasNotification($this->admin(), 'premium.expiring'));
        $this->assertTrue($this->hasNotification($rep, 'premium.expiring'));
        $this->assertNotNull($premiumRequest->fresh()->expiry_warned_at);
        Mail::assertQueued(PremiumExpiryWarningMail::class, function ($mail) use ($rep) {
            return $mail->hasTo($rep->email);
        });

        // Second run: no duplicate notifications, no second mail.
        Artisan::call('madrasakhoj:premium-expiring');
        $this->assertSame(1, $this->notificationCount($this->admin(), 'premium.expiring'));
        $this->assertSame(1, $this->notificationCount($rep, 'premium.expiring'));
        $this->assertCount(1, Mail::queued(PremiumExpiryWarningMail::class));
    }

    public function test_premium_expiring_command_marks_expired_without_warning(): void
    {
        $madrasah = $this->makeMadrasah();
        $plan = PremiumPlan::where('placement', 'homepage')->firstOrFail();

        $premiumRequest = PremiumRequest::create([
            'madrasah_id' => $madrasah->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $this->admin()->id,
            'status' => 'approved',
            'payment_method' => 'bkash',
            'trx_id' => 'TRX888888',
            'price_bdt' => 2000,
            'starts_at' => now()->subDays(40),
            'expires_at' => now()->subDay(),
        ]);

        Artisan::call('madrasakhoj:premium-expiring');

        $this->assertSame('expired', $premiumRequest->fresh()->status);
        $this->assertFalse($this->hasNotification($this->admin(), 'premium.expiring'));
    }
}
