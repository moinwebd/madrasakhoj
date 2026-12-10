<?php

namespace Tests\Feature;

use App\Jobs\CheckLinksJob;
use App\Jobs\ProcessCoverImage;
use App\Models\CoverRequest;
use App\Models\District;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\LinkCheck;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\MadrasahUpdateRequest;
use App\Models\Notice;
use App\Models\PremiumPlan;
use App\Models\PremiumRequest;
use App\Models\Review;
use App\Models\Submission;
use App\Models\Upazila;
use App\Models\User;
use App\Models\VerificationHistory;
use App\Notifications\MadrasaKhojNotification;
use App\Support\CsvImport;
use App\Support\UniqueSlug;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regression tests for the backend audit fixes (worker A1).
 * One test per fix; each test fails on the old code and passes
 * with the fix applied.
 */
class AuditFixesBackendTest extends TestCase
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

    protected function otherDistrict(): District
    {
        return District::where('slug', '!=', 'mymensingh')->firstOrFail();
    }

    protected function makeMadrasah(array $overrides = []): Madrasah
    {
        return Madrasah::create(array_merge([
            'name' => 'Audit Test Madrasah '.uniqid(),
            'name_bn' => 'অডিট টেস্ট মাদ্রাসা '.uniqid(),
            'slug' => 'audit-test-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
        ], $overrides));
    }

    protected function makeRep(Madrasah $madrasah, ?User $user = null): User
    {
        $user ??= User::factory()->create([
            'email' => 'audit-rep-'.$madrasah->id.'-'.uniqid().'@example.com',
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

    protected function jobPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'হিফজ শিক্ষক আবশ্যক',
            'type' => 'হিফজ শিক্ষক',
            'description' => 'অভিজ্ঞ হিফজ শিক্ষক প্রয়োজন।',
            'vacancies' => 2,
            'deadline' => now()->addMonth()->toDateString(),
            'contact' => '01711111111',
        ], $overrides);
    }

    protected function noticePayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'ভর্তি বিজ্ঞপ্তি',
            'body' => 'ভর্তি চলছে।',
        ], $overrides);
    }

    protected function adminEditPayload(Madrasah $madrasah, array $overrides = []): array
    {
        return array_merge([
            'name' => $madrasah->name,
            'name_bn' => $madrasah->name_bn,
            'slug' => $madrasah->slug,
            'type' => $madrasah->type,
            'district_id' => $madrasah->district_id,
            'verified' => $madrasah->verified ? '1' : '0',
        ], $overrides);
    }

    // --- Fix 1: rejected rep job can be resubmitted ---

    public function test_fix01_rejected_rep_job_can_be_resubmitted_and_notifies_admin(): void
    {
        Notification::fake();
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $job = Job::create([
            'title' => 'পুরোনো বিজ্ঞপ্তি',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'rejected',
            'created_by' => $rep->id,
        ]);

        $this->actingAs($rep)
            ->put(route('rep.jobs.update', [$madrasah, $job]), $this->jobPayload())
            ->assertRedirect(route('rep.jobs.index', $madrasah));

        $this->assertSame('pending', $job->fresh()->status);
        Notification::assertSentTo($this->admin(), MadrasaKhojNotification::class);
    }

    // --- Fix 2: rejected rep notice can be edited/deleted ---

    public function test_fix02_rejected_rep_notice_can_be_edited_back_to_draft(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $notice = Notice::create([
            'madrasah_id' => $madrasah->id,
            'title' => 'বাতিল নোটিশ',
            'body' => 'পুরোনো লেখা।',
            'status' => 'rejected',
        ]);

        $this->actingAs($rep)
            ->put(route('rep.notices.update', [$madrasah, $notice]), $this->noticePayload(['title' => 'সংশোধিত নোটিশ']))
            ->assertRedirect(route('rep.notices.index', $madrasah));

        $notice->refresh();
        $this->assertSame('draft', $notice->status);
        $this->assertSame('সংশোধিত নোটিশ', $notice->title);
    }

    public function test_fix02_rejected_rep_notice_can_be_deleted_but_published_cannot(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $rejected = Notice::create([
            'madrasah_id' => $madrasah->id, 'title' => 'বাতিল', 'body' => 'x', 'status' => 'rejected',
        ]);
        $published = Notice::create([
            'madrasah_id' => $madrasah->id, 'title' => 'প্রকাশিত', 'body' => 'x', 'status' => 'published',
        ]);

        $this->actingAs($rep)
            ->delete(route('rep.notices.destroy', [$madrasah, $rejected]))
            ->assertRedirect(route('rep.notices.index', $madrasah));
        $this->assertNull(Notice::find($rejected->id));

        $this->actingAs($rep)
            ->delete(route('rep.notices.destroy', [$madrasah, $published]))
            ->assertForbidden();
        $this->assertNotNull(Notice::find($published->id));
    }

    // --- Fix 3: district/upazila mismatch rejected ---

    public function test_fix03_upazila_from_another_district_is_rejected(): void
    {
        $foreignUpazila = Upazila::where('district_id', $this->otherDistrict()->id)->firstOrFail();

        // Public submission form.
        $this->post(route('submissions.store'), [
            'name' => 'Mismatch Madrasah',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'upazila_id' => $foreignUpazila->id,
        ])->assertSessionHasErrors('upazila_id');
        $this->assertSame(0, Submission::count());

        // Registration form.
        $this->post(route('rep.register.store'), [
            'name' => 'Reg User',
            'email' => 'mismatch-reg@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'madrasah_name' => 'Mismatch Reg Madrasah',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'upazila_id' => $foreignUpazila->id,
        ])->assertSessionHasErrors('upazila_id');
        $this->assertNull(User::where('email', 'mismatch-reg@example.com')->first());

        // Admin edit.
        $madrasah = $this->makeMadrasah();
        $this->actingAs($this->admin())
            ->put(route('admin.madrasahs.update', $madrasah), $this->adminEditPayload($madrasah, [
                'upazila_id' => $foreignUpazila->id,
            ]))->assertSessionHasErrors('upazila_id');

        // Same-district upazila is fine.
        $ownUpazila = Upazila::where('district_id', $this->district()->id)->firstOrFail();
        $this->post(route('submissions.store'), [
            'name' => 'Match Madrasah',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'upazila_id' => $ownUpazila->id,
        ])->assertRedirect();
        $this->assertSame(1, Submission::count());
    }

    // --- Fix 4: linking an existing email keeps its password ---

    public function test_fix04_linking_existing_email_keeps_old_password(): void
    {
        $madrasah = $this->makeMadrasah();
        $existing = User::factory()->create([
            'email' => 'existing-rep@example.com',
            'password' => Hash::make('OldPassword1'),
            'is_admin' => false,
        ]);

        $response = $this->actingAs($this->admin())->post(
            route('admin.representatives.store', $madrasah),
            [
                'name' => 'Existing Rep',
                'email' => 'existing-rep@example.com',
                'password' => 'NewPassword1',
                'password_confirmation' => 'NewPassword1',
            ]
        );
        $response->assertRedirect();
        $this->assertTrue(Hash::check('OldPassword1', $existing->fresh()->password));
        $this->assertFalse(Hash::check('NewPassword1', $existing->fresh()->password));
        $this->assertStringContainsString(
            'আগের পাসওয়ার্ডই প্রযোজ্য',
            (string) $response->getSession()->get('success')
        );
        $this->assertTrue(MadrasahRepresentative::where('user_id', $existing->id)
            ->where('madrasah_id', $madrasah->id)->exists());
    }

    public function test_fix04_linking_new_email_creates_account_with_given_password(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->actingAs($this->admin())->post(
            route('admin.representatives.store', $madrasah),
            [
                'name' => 'Brand New Rep',
                'email' => 'brand-new-rep@example.com',
                'password' => 'NewPassword1',
                'password_confirmation' => 'NewPassword1',
            ]
        )->assertRedirect();

        $user = User::where('email', 'brand-new-rep@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('NewPassword1', $user->password));
        $this->assertSame('representative', $user->role);
    }

    // --- Fix 5: slug must be alpha_dash ---

    public function test_fix05_admin_slug_must_be_alpha_dash(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->actingAs($this->admin())
            ->put(route('admin.madrasahs.update', $madrasah), $this->adminEditPayload($madrasah, [
                'slug' => 'bad slug with spaces!',
            ]))->assertSessionHasErrors('slug');

        $this->actingAs($this->admin())
            ->put(route('admin.madrasahs.update', $madrasah), $this->adminEditPayload($madrasah, [
                'slug' => 'good-slug-123',
            ]))->assertRedirect();
        $this->assertSame('good-slug-123', $madrasah->fresh()->slug);
    }

    // --- Fix 6: notice create redirects to the notices index ---

    public function test_fix06_notice_create_redirects_to_notices_index(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.notices.store'), [
                'title' => 'অডিট নোটিশ',
                'body' => 'বিজ্ঞপ্তির লেখা।',
                'status' => 'draft',
            ])
            ->assertRedirect(route('admin.notices.index'));

        $this->assertSame(1, Notice::where('title', 'অডিট নোটিশ')->count());
    }

    // --- Fix 7: rep registration is transactional ---

    public function test_fix07_rep_registration_creates_user_and_submission_together(): void
    {
        $this->post(route('rep.register.store'), [
            'name' => 'Txn User',
            'email' => 'txn-reg@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'madrasah_name' => 'Txn Madrasah',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
        ])->assertRedirect(route('rep.pending'));

        $user = User::where('email', 'txn-reg@example.com')->firstOrFail();
        $this->assertSame('representative', $user->role);
        $submission = Submission::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('pending', $submission->status);
        $this->assertSame('Txn Madrasah', $submission->name);
    }

    // --- Fix 8: admin edit toggling verified writes history ---

    public function test_fix08_admin_edit_verification_toggle_writes_history(): void
    {
        $madrasah = $this->makeMadrasah(['verified' => false]);

        $this->actingAs($this->admin())
            ->put(route('admin.madrasahs.update', $madrasah), $this->adminEditPayload($madrasah, [
                'verified' => '1',
            ]))->assertRedirect();

        $this->assertTrue($madrasah->fresh()->verified);
        $this->assertTrue(VerificationHistory::where('madrasah_id', $madrasah->id)
            ->where('action', 'verified')->exists());

        $this->actingAs($this->admin())
            ->put(route('admin.madrasahs.update', $madrasah), $this->adminEditPayload($madrasah, [
                'verified' => '0',
            ]))->assertRedirect();

        $this->assertFalse($madrasah->fresh()->verified);
        $this->assertTrue(VerificationHistory::where('madrasah_id', $madrasah->id)
            ->where('action', 'unverified')->exists());
    }

    // --- Fix 9: link check rotates past the first 100 ---

    public function test_fix09_link_check_rotates_past_first_100(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        // Seeded madrasahs may also have websites — clear them so
        // only the 105 created below are in play.
        Madrasah::query()->update(['website' => null]);

        $madrasahs = collect();
        for ($i = 0; $i < 105; $i++) {
            $madrasahs->push($this->makeMadrasah(['website' => 'https://example-'.$i.'.com']));
        }

        (new CheckLinksJob(100))->handle();
        $ids = $madrasahs->pluck('id')->all();
        $this->assertSame(100, LinkCheck::whereIn('madrasah_id', $ids)->count());

        // The 5 never-checked madrasahs are the last ones by id.
        $unchecked = $madrasahs->reject(fn ($m) => LinkCheck::where('madrasah_id', $m->id)->exists());
        $this->assertSame(5, $unchecked->count());
        $this->assertSame(
            $madrasahs->sortByDesc('id')->take(5)->pluck('id')->sort()->values()->all(),
            $unchecked->pluck('id')->sort()->values()->all()
        );

        // Second run picks up the remaining 5 first.
        (new CheckLinksJob(100))->handle();
        $this->assertSame(105, LinkCheck::whereIn('madrasah_id', $ids)->count());
    }

    // --- Fix 10: duplicate guards ---

    public function test_fix10_duplicate_job_application_claim_and_review_are_rejected(): void
    {
        $madrasah = $this->makeMadrasah();
        $job = Job::create([
            'title' => 'শিক্ষক আবশ্যক',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'approved',
            'deadline' => now()->addMonth()->toDateString(),
        ]);

        // Same phone, same job, within 30 days.
        $this->post(route('jobs.apply', $job->id), [
            'name' => 'আবেদনকারী', 'phone' => '01711111111', 'message' => 'আবেদন।',
        ])->assertRedirect();
        $this->assertSame(1, JobApplication::count());

        $this->post(route('jobs.apply', $job->id), [
            'name' => 'আবেদনকারী', 'phone' => '01711111111', 'message' => 'আবার আবেদন।',
        ])->assertSessionHas('error');
        $this->assertSame(1, JobApplication::count());

        // A different phone may still apply.
        $this->post(route('jobs.apply', $job->id), [
            'name' => 'অন্য আবেদনকারী', 'phone' => '01722222222',
        ])->assertRedirect();
        $this->assertSame(2, JobApplication::count());

        // One pending claim per madrasah.
        $claimPayload = [
            'claimant_name' => 'দাবিদার', 'claimant_phone' => '01733333333',
            'relation' => 'মুহতামিম', 'message' => 'এটি আমার মাদ্রাসা।',
        ];
        $this->post(route('claims.store', $madrasah->slug), $claimPayload)->assertRedirect();
        $this->assertSame(1, Submission::where('kind', 'claim')->count());

        $this->post(route('claims.store', $madrasah->slug), $claimPayload)
            ->assertSessionHas('error');
        $this->assertSame(1, Submission::where('kind', 'claim')->count());

        // One pending review per madrasah + reviewer name.
        $reviewPayload = ['name' => 'পর্যালোচক', 'rating' => 5, 'comment' => 'ভালো মাদ্রাসা।'];
        $this->post(route('reviews.store', $madrasah->slug), $reviewPayload)->assertRedirect();
        $this->assertSame(1, Review::count());

        $this->post(route('reviews.store', $madrasah->slug), $reviewPayload)
            ->assertSessionHas('error');
        $this->assertSame(1, Review::count());

        // A different reviewer may still review.
        $this->post(route('reviews.store', $madrasah->slug), [
            'name' => 'অন্য পর্যালোচক', 'rating' => 4, 'comment' => 'মোটামুটি ভালো।',
        ])->assertRedirect();
        $this->assertSame(2, Review::count());
    }

    public function test_fix10_job_application_older_than_30_days_is_allowed_again(): void
    {
        $madrasah = $this->makeMadrasah();
        $job = Job::create([
            'title' => 'শিক্ষক আবশ্যক',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'approved',
            'deadline' => now()->addMonth()->toDateString(),
        ]);
        $old = JobApplication::create([
            'job_id' => $job->id, 'name' => 'পুরোনো আবেদনকারী',
            'phone' => '01711111111',
        ]);
        // created_at is not fillable — backdate it directly.
        $old->forceFill(['created_at' => now()->subDays(31)])->save();

        $this->post(route('jobs.apply', $job->id), [
            'name' => 'আবেদনকারী', 'phone' => '01711111111',
        ])->assertRedirect();
        $this->assertSame(2, JobApplication::count());
    }

    // --- Fix 11: stale pending cover/logo requests ---

    protected function makePendingCoverRequest(Madrasah $madrasah, string $kind = 'cover', ?string $createdAt = null): CoverRequest
    {
        $path = "{$kind}s/pending/audit-".uniqid().'.webp';
        Storage::disk('public')->put($path, 'x');

        $request = CoverRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $this->admin()->id,
            'path' => $path,
            'kind' => $kind,
            'width' => 800,
            'height' => 600,
            'status' => 'pending',
        ]);

        if ($createdAt !== null) {
            // created_at is not fillable — backdate it directly.
            $request->forceFill([
                'created_at' => now()->parse($createdAt),
                'updated_at' => now()->parse($createdAt),
            ])->save();
        }

        return $request;
    }

    public function test_fix11a_admin_cover_upload_clears_pending_cover_request(): void
    {
        $madrasah = $this->makeMadrasah();
        $pending = $this->makePendingCoverRequest($madrasah, 'cover');

        $this->actingAs($this->admin())->post(
            route('admin.madrasahs.cover.store', $madrasah),
            ['cover' => UploadedFile::fake()->image('cover.jpg', 800, 600)]
        )->assertRedirect();

        $this->assertNull(CoverRequest::find($pending->id));
        $this->assertFalse(Storage::disk('public')->exists($pending->path));
    }

    public function test_fix11a_admin_cover_remove_clears_pending_cover_request(): void
    {
        $madrasah = $this->makeMadrasah(['cover_image_path' => 'covers/live.webp']);
        Storage::disk('public')->put('covers/live.webp', 'x');
        $pending = $this->makePendingCoverRequest($madrasah, 'cover');

        $this->actingAs($this->admin())
            ->delete(route('admin.madrasahs.cover.destroy', $madrasah))
            ->assertRedirect();

        $this->assertNull(CoverRequest::find($pending->id));
    }

    public function test_fix11b_approving_cover_request_after_live_change_is_refused(): void
    {
        $madrasah = $this->makeMadrasah(['cover_image_path' => 'covers/live.webp']);
        Storage::disk('public')->put('covers/live.webp', 'x');
        // Live file is new (mtime now); the request is 2 days old.
        $pending = $this->makePendingCoverRequest($madrasah, 'cover', now()->subDays(2)->toDateTimeString());

        $this->actingAs($this->admin())
            ->post(route('admin.cover-requests.approve', $pending))
            ->assertSessionHas('error');

        $this->assertSame('pending', $pending->fresh()->status);
        $this->assertSame('covers/live.webp', $madrasah->fresh()->cover_image_path);
    }

    public function test_fix11b_approving_cover_request_with_older_live_image_succeeds(): void
    {
        $madrasah = $this->makeMadrasah(['cover_image_path' => 'covers/live.webp']);
        Storage::disk('public')->put('covers/live.webp', 'x');
        // Live file mtime forced 2 days ago; the request is new.
        touch(Storage::disk('public')->path('covers/live.webp'), now()->subDays(2)->timestamp);
        $pending = $this->makePendingCoverRequest($madrasah, 'cover');

        $this->actingAs($this->admin())
            ->post(route('admin.cover-requests.approve', $pending))
            ->assertRedirect();

        $this->assertSame('approved', $pending->fresh()->status);
        $this->assertSame('covers/'.basename($pending->path), $madrasah->fresh()->cover_image_path);
    }

    // --- Fix 12: abandoned import previews are cleaned up ---

    public function test_fix12_cleanup_imports_command_deletes_old_previews(): void
    {
        Storage::disk('local')->put('imports/old-token.csv', "name\nOld\n");
        Storage::disk('local')->put('imports/new-token.csv', "name\nNew\n");
        touch(Storage::disk('local')->path('imports/old-token.csv'), now()->subHours(25)->timestamp);

        $exit = Artisan::call('madrasakhoj:cleanup-imports');
        $this->assertSame(0, $exit);
        $this->assertFalse(Storage::disk('local')->exists('imports/old-token.csv'));
        $this->assertTrue(Storage::disk('local')->exists('imports/new-token.csv'));
        $this->assertStringContainsString('1', Artisan::output());

        // Clean up so later tests that glob imports/ start empty.
        Storage::disk('local')->delete('imports/new-token.csv');
    }

    // --- Fix 13: out-of-order live cover uploads ---

    protected function realJpegContents(): string
    {
        $img = imagecreatetruecolor(100, 60);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 30, 30));
        $path = tempnam(sys_get_temp_dir(), 'audit-cover').'.jpg';
        imagejpeg($img, $path, 90);
        imagedestroy($img);
        $contents = file_get_contents($path);
        unlink($path);

        return $contents;
    }

    public function test_fix13_older_live_cover_job_does_not_clobber_newer_live_cover(): void
    {
        $madrasah = $this->makeMadrasah(['cover_image_path' => 'covers/original.webp']);
        Storage::disk('public')->put('covers/original.webp', 'x');

        // Newer upload already applied: live is now the newer file.
        Storage::disk('public')->put('covers/newer.webp', 'x');
        $madrasah->update(['cover_image_path' => 'covers/newer.webp']);

        // An older job (dispatched when live was still 'original')
        // finishes now with its own output.
        $tempPath = 'covers/tmp/audit-older';
        Storage::disk('public')->put($tempPath, $this->realJpegContents());
        (new ProcessCoverImage($madrasah->id, $tempPath, 'live', null, 'covers/original.webp', 'cover'))->handle();

        // Live must still be the newer file, and the older job's
        // output must have been cleaned up (the older live file is
        // left alone — it is no longer live, so deleting it is not
        // this job's business).
        $this->assertSame('covers/newer.webp', $madrasah->fresh()->cover_image_path);
        $this->assertFalse(Storage::disk('public')->exists($tempPath));
        $this->assertFalse(Storage::disk('public')->exists('covers/'.$madrasah->slug.'-audit-older.webp'));
        $this->assertTrue(Storage::disk('public')->exists('covers/newer.webp'));
    }

    public function test_fix13_live_cover_job_applies_when_live_is_still_the_old_path(): void
    {
        $madrasah = $this->makeMadrasah(['cover_image_path' => 'covers/original.webp']);
        Storage::disk('public')->put('covers/original.webp', 'x');

        $tempPath = 'covers/tmp/audit-current';
        Storage::disk('public')->put($tempPath, $this->realJpegContents());
        (new ProcessCoverImage($madrasah->id, $tempPath, 'live', null, 'covers/original.webp', 'cover'))->handle();

        $this->assertNotSame('covers/original.webp', $madrasah->fresh()->cover_image_path);
        $this->assertStringStartsWith('covers/', $madrasah->fresh()->cover_image_path);
        $this->assertFalse(Storage::disk('public')->exists('covers/original.webp'));
        $this->assertFalse(Storage::disk('public')->exists($tempPath));
    }

    // --- Fix 14: sitemap includes /notices + lastmod ---

    public function test_fix14_sitemap_includes_notices_with_lastmod_and_job_lastmod(): void
    {
        $madrasah = $this->makeMadrasah();
        Notice::create([
            'madrasah_id' => $madrasah->id, 'title' => 'নোটিশ', 'body' => 'x',
            'status' => 'published', 'publish_date' => now()->toDateString(),
        ]);
        $job = Job::create([
            'title' => 'শিক্ষক আবশ্যক',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'approved',
            'deadline' => now()->addMonth()->toDateString(),
        ]);

        $response = $this->get(route('sitemap'));
        $response->assertOk();
        $xml = $response->getContent();
        $this->assertStringContainsString(config('app.url').'/notices', $xml);
        $this->assertStringContainsString('<priority>0.6</priority>', $xml);
        $this->assertStringContainsString(config('app.url').'/chakri/'.$job->id, $xml);
        $this->assertStringContainsString('<lastmod>'.$job->fresh()->updated_at->toDateString().'</lastmod>', $xml);
    }

    // --- Fix 15: comparison eager-loads approvedReviews ---

    public function test_fix15_comparison_eager_loads_approved_reviews(): void
    {
        $a = $this->makeMadrasah();
        $b = $this->makeMadrasah();
        Review::create(['madrasah_id' => $a->id, 'name' => 'A', 'rating' => 5, 'comment' => 'ভালো।', 'status' => 'approved']);

        $response = $this->get(route('madrasahs.compare', ['ids' => [$a->id, $b->id]]));
        $response->assertOk();

        $madrasahs = $response->viewData('madrasahs');
        $this->assertNotEmpty($madrasahs);
        foreach ($madrasahs as $m) {
            $this->assertTrue($m->relationLoaded('approvedReviews'), 'approvedReviews must be eager-loaded');
        }
    }

    // --- Fix 16: one shared limit set for rep + admin edits ---

    public function test_fix16_admin_edit_accepts_values_the_rep_path_allows(): void
    {
        $madrasah = $this->makeMadrasah();

        // Rep path allows description up to 5000 and teachers up to
        // 1,000,000 — the admin edit must accept the same values, or
        // an approved rep value bricks later admin edits.
        $this->actingAs($this->admin())
            ->put(route('admin.madrasahs.update', $madrasah), $this->adminEditPayload($madrasah, [
                'description' => str_repeat('অ', 4000),
                'teachers_count' => 500000,
            ]))->assertRedirect();

        $madrasah->refresh();
        $this->assertSame(4000, mb_strlen($madrasah->description));
        $this->assertSame(500000, $madrasah->teachers_count);
    }

    // --- Fix 17: update-request approval is transactional + re-validated ---

    public function test_fix17_update_request_approve_ignores_non_editable_fields(): void
    {
        $madrasah = $this->makeMadrasah(['name' => 'Original Name', 'phone' => '01711111111']);
        $request = MadrasahUpdateRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $this->makeRep($madrasah)->id,
            'changes' => [
                'phone' => '01822222222',
                // Identity fields must never be applied from a request.
                'name' => 'Hacked Name',
                'slug' => 'hacked-slug',
                'verified' => true,
            ],
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.update-requests.approve', $request))
            ->assertRedirect();

        $madrasah->refresh();
        $this->assertSame('01822222222', $madrasah->phone);
        $this->assertSame('Original Name', $madrasah->name);
        $this->assertNotSame('hacked-slug', $madrasah->slug);
        $this->assertSame('approved', $request->fresh()->status);
    }

    public function test_fix17_update_request_approve_rejects_values_over_the_shared_limit(): void
    {
        $madrasah = $this->makeMadrasah();
        $request = MadrasahUpdateRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $this->makeRep($madrasah)->id,
            'changes' => ['description' => str_repeat('অ', 6000)],
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.update-requests.approve', $request))
            ->assertSessionHasErrors('description');

        $this->assertSame('pending', $request->fresh()->status);
        $this->assertNull($madrasah->fresh()->description);
    }

    // --- Fix 18: CSV length/range checks + transactional confirm ---

    public function test_fix18_csv_row_with_overlong_fields_is_flagged(): void
    {
        $row = [
            'name' => str_repeat('A', 300),
            'name_bn' => str_repeat('অ', 300),
            'type' => 'qawmi',
            'district' => 'mymensingh',
            'phone' => str_repeat('1', 60),
            'email' => str_repeat('a', 250).'@example.com',
            'teachers_count' => '2000000',
            'description' => str_repeat('অ', 6000),
        ];
        $validated = CsvImport::validateRow($row);

        $this->assertNotEmpty($validated['errors']);
        $this->assertStringContainsString('২৫৫', implode(' ', $validated['errors']));
        $this->assertStringContainsString('৫০০০', implode(' ', $validated['errors']));
        $this->assertStringContainsString('১০,০০,০০০', implode(' ', $validated['errors']));
    }

    public function test_fix18_csv_confirm_imports_and_deletes_file_only_after_success(): void
    {
        $csv = "name,type,district,phone\n"
            ."Confirm Txn Madrasah,qawmi,mymensingh,01744444444\n"
            ."Bad Row,,mymensingh,\n";

        $this->actingAs($this->admin())->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
        $preview = $this->post($this->adminUrl('/amdani/preview'), [
            'csv' => UploadedFile::fake()->createWithContent('import.csv', $csv),
        ]);
        $preview->assertOk();

        $files = glob(storage_path('app/private/imports/*.csv'));
        $this->assertNotEmpty($files);
        $token = basename($files[0], '.csv');

        $confirm = $this->post($this->adminUrl('/amdani/confirm'), ['token' => $token, 'rows' => [0, 1]]);
        $confirm->assertRedirect(route('admin.dashboard'));

        $this->assertNotNull(Madrasah::where('name', 'Confirm Txn Madrasah')->first());
        $this->assertNull(Madrasah::where('name', 'Bad Row')->first());
        $this->assertFalse(is_file($files[0]), 'Staged CSV file should be deleted after a successful confirm.');
    }

    // --- Fix 19: HEAD 405 retried with GET ---

    public function test_fix19_head_405_retries_with_get_before_marking_broken(): void
    {
        Http::fake(function ($request) {
            return $request->method() === 'HEAD'
                ? Http::response('', 405)
                : Http::response('', 200);
        });

        // Seeded madrasahs may also have websites — clear them so
        // only the madrasah below is in play.
        Madrasah::query()->update(['website' => null]);
        $madrasah = $this->makeMadrasah(['website' => 'https://head-rejecting.example.com']);

        (new CheckLinksJob(10))->handle();

        $check = LinkCheck::where('madrasah_id', $madrasah->id)->firstOrFail();
        $this->assertSame('ok', $check->status);
        $this->assertSame(200, $check->http_status);
    }

    public function test_fix19_head_405_and_get_404_is_broken(): void
    {
        Http::fake(function ($request) {
            return $request->method() === 'HEAD'
                ? Http::response('', 405)
                : Http::response('', 404);
        });

        Madrasah::query()->update(['website' => null]);
        $madrasah = $this->makeMadrasah(['website' => 'https://gone.example.com']);

        (new CheckLinksJob(10))->handle();

        $check = LinkCheck::where('madrasah_id', $madrasah->id)->firstOrFail();
        $this->assertSame('broken', $check->status);
        $this->assertSame(404, $check->http_status);
    }

    // --- Fix 20: premium approval transaction + lock ---

    public function test_fix20_premium_approval_still_works_and_blocks_fourth_slot(): void
    {
        $plan = PremiumPlan::where('placement', 'homepage')->firstOrFail();

        // Fill the 3 homepage slots.
        for ($i = 0; $i < 3; $i++) {
            $m = $this->makeMadrasah();
            $req = PremiumRequest::create([
                'madrasah_id' => $m->id,
                'premium_plan_id' => $plan->id,
                'user_id' => $this->admin()->id,
                'status' => 'pending',
                'payment_method' => 'bkash',
                'trx_id' => 'TRX'.uniqid(),
            ]);
            $this->actingAs($this->admin())
                ->post(route('admin.premium-requests.approve', $req))
                ->assertRedirect();
            $this->assertSame('approved', $req->fresh()->status);
        }

        // Fourth approval must be blocked (slot check inside the
        // transaction sees the three approvals).
        $fourth = $this->makeMadrasah();
        $req = PremiumRequest::create([
            'madrasah_id' => $fourth->id,
            'premium_plan_id' => $plan->id,
            'user_id' => $this->admin()->id,
            'status' => 'pending',
            'payment_method' => 'bkash',
            'trx_id' => 'TRX'.uniqid(),
        ]);
        $this->actingAs($this->admin())
            ->post(route('admin.premium-requests.approve', $req))
            ->assertSessionHas('error');
        $this->assertSame('pending', $req->fresh()->status);
    }

    // --- Fix 21: clearing coordinates clears the source ---

    public function test_fix21_clearing_coordinates_clears_source(): void
    {
        $madrasah = $this->makeMadrasah([
            'latitude' => 24.75,
            'longitude' => 90.4,
            'coordinates_source' => 'Google Maps',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.madrasahs.coordinates', $madrasah), [
                'latitude' => '',
                'longitude' => '',
            ])->assertRedirect();

        $madrasah->refresh();
        $this->assertNull($madrasah->latitude);
        $this->assertNull($madrasah->longitude);
        $this->assertNull($madrasah->coordinates_source);
    }

    // --- Fix 22: shared UniqueSlug helper ---

    public function test_fix22_unique_slug_helper_deduplicates_for_both_callers(): void
    {
        $this->makeMadrasah(['name' => 'Same Name', 'slug' => 'same-name']);

        $this->assertSame('same-name-2', UniqueSlug::make('Same Name'));
        $this->assertSame('madrasah', UniqueSlug::make(null));
        $this->assertSame('madrasah', UniqueSlug::make('!!!'));

        $attrs = CsvImport::makeAttributes([
            'name' => 'Same Name', 'name_bn' => null, 'type' => 'qawmi',
        ]);
        $this->assertSame('same-name-2', $attrs['slug']);
    }

    // --- Fix 23: export escapes formula cells ---

    public function test_fix23_export_prefixes_formula_cells_with_a_quote(): void
    {
        $this->makeMadrasah([
            'name' => '=HYPERLINK("https://evil.example")',
            'phone' => '+8801711111111',
            'description' => '  @cmd',
        ]);
        $this->makeMadrasah(['name' => 'Normal Name', 'description' => 'plain text']);

        $response = $this->actingAs($this->admin())->get($this->adminUrl('/roptani'));
        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+8801711111111", $csv);
        $this->assertStringContainsString("'  @cmd", $csv);
        $this->assertStringContainsString('Normal Name', $csv);
        $this->assertStringNotContainsString("\n=HYPERLINK", $csv);
    }

    // --- Fix 24: POST /locale is throttled ---

    public function test_fix24_locale_post_is_throttled(): void
    {
        // 30 allowed within a minute; the 31st must be throttled.
        for ($i = 0; $i < 31; $i++) {
            $response = $this->post(route('locale.switch'), ['locale' => 'en']);
            if ($i < 30) {
                $this->assertNotSame(429, $response->getStatusCode(), "Request {$i} should not be throttled yet");
            }
        }
        $this->assertSame(429, $response->getStatusCode());
    }

    // --- Extra: User $fillable hardening (audit W2-L6c) ---

    public function test_user_mass_assignment_cannot_set_is_admin_or_role(): void
    {
        $user = User::create([
            'name' => 'Mass Assign Attempt',
            'email' => 'mass-assign@example.com',
            'password' => Hash::make('password'),
            'is_admin' => true,
            'role' => 'super_admin',
        ]);

        $this->assertFalse($user->fresh()->is_admin);
        $this->assertNotSame('super_admin', $user->fresh()->role);
    }

    public function test_user_factory_admin_flag_still_works_via_explicit_assignment(): void
    {
        // Factories go through fill(), so is_admin/role must be set
        // explicitly — this documents the trade-off of the hardening.
        $user = User::factory()->create(['email' => 'factory-admin@example.com']);
        $user->is_admin = true;
        $user->role = 'admin';
        $user->save();

        $this->assertTrue($user->fresh()->is_admin);
        $this->assertSame('admin', $user->fresh()->role);
    }
}
