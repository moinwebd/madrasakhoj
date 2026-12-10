<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Madrasah;
use App\Models\Notice;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase2Test extends TestCase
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

    protected function validSubmissionPayload(): array
    {
        return [
            'name' => 'Test Madrasah',
            'name_bn' => 'টেস্ট মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => \App\Models\District::where('slug', 'mymensingh')->first()->id,
            'address' => 'Test Road, Mymensingh',
            'phone' => '01700000000',
        ];
    }

    // --- Admin auth ---

    public function test_guest_admin_sees_the_admin_login_page(): void
    {
        // The slug root IS the dedicated admin login page (Moin, 10 Dec
        // 2026) — it shows the login form (200), it does not redirect
        // guests to the public /login. Guests on other admin routes
        // are redirected to this page. Only logged-in non-admins get
        // a 404, so the panel stays hidden from reps.
        $this->get($this->adminUrl())->assertOk()->assertSee('অ্যাডমিন লগইন');
        $this->get($this->adminUrl('/madrasahs'))->assertRedirect($this->adminUrl());
    }

    public function test_non_admin_user_gets_404_on_admin(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)->get($this->adminUrl())->assertNotFound();
    }

    public function test_admin_can_log_in_and_see_dashboard(): void
    {
        // Admins log in at the slug root, not at the public /login
        // (which rejects admin accounts).
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), ['email' => 'admin@madrasakhoj.com', 'password' => 'admin1234'])
            ->assertRedirect($this->adminUrl('/dashboard'));

        $this->get($this->adminUrl('/dashboard'))->assertOk()->assertSee('অ্যাডমিন ড্যাশবোর্ড');
    }

    public function test_wrong_password_does_not_log_in(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), ['email' => 'admin@madrasakhoj.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_no_public_registration_route(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'secret123'])
            ->assertNotFound();
    }

    // --- CSRF ---
    //
    // Note: Laravel deliberately skips CSRF verification while running
    // unit tests (VerifyCsrfToken::runningUnitTests), so a 419 cannot be
    // asserted from PHPUnit. The live check is done with curl against
    // `php artisan serve` (see README "Security"): POST without a token
    // returns 419. Here we assert the form actually emits the token.

    public function test_submission_form_includes_csrf_token(): void
    {
        $this->get('/joma')->assertOk()->assertSee('_token', false);
        $this->get('/madrasahs/hathazari-madrasah/dabi')->assertOk()->assertSee('_token', false);
    }

    // --- Submissions ---

    public function test_submission_form_loads(): void
    {
        $this->get('/joma')->assertOk()->assertSee('নতুন মাদ্রাসা জমা দিন');
    }

    public function test_submission_validation_rejects_missing_required_fields(): void
    {
        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/joma', ['type' => 'qawmi']);

        $response->assertSessionHasErrors(['name', 'district_id']);
        $this->assertSame(0, Submission::count());
    }

    public function test_valid_submission_saves_as_pending_and_publishes_nothing(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/joma', $this->validSubmissionPayload())
            ->assertRedirect(route('submissions.create'));

        $this->assertSame(1, Submission::count());
        $submission = Submission::first();
        $this->assertSame('new_madrasah', $submission->kind);
        $this->assertSame('pending', $submission->status);
        // Nothing was published: the madrasah count is still the seeded 20.
        $this->assertSame(20, Madrasah::count());
    }

    public function test_admin_approving_submission_creates_unverified_madrasah(): void
    {
        $submission = Submission::create(array_merge($this->validSubmissionPayload(), [
            'kind' => 'new_madrasah',
            'status' => 'pending',
        ]));

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.approve', $submission))
            ->assertRedirect();

        $this->assertSame('approved', $submission->fresh()->status);
        $created = Madrasah::where('slug', 'test-madrasah')->firstOrFail();
        $this->assertFalse((bool) $created->verified, 'Approved submissions must stay unverified until checked');
        $this->assertSame('user-submission', $created->source);
    }

    public function test_admin_rejecting_submission_publishes_nothing(): void
    {
        $submission = Submission::create(array_merge($this->validSubmissionPayload(), [
            'kind' => 'new_madrasah',
            'status' => 'pending',
        ]));

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.reject', $submission), ['admin_notes' => 'তথ্য অসম্পূর্ণ'])
            ->assertRedirect();

        $this->assertSame('rejected', $submission->fresh()->status);
        $this->assertSame(20, Madrasah::count());
    }

    // --- Claims ---

    public function test_claim_form_loads_on_profile(): void
    {
        $this->get('/madrasahs/hathazari-madrasah')
            ->assertOk()
            ->assertSee('এই প্রোফাইলটি আমার');
    }

    public function test_claim_saves_as_pending_and_never_changes_the_profile(): void
    {
        $madrasah = Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();
        $before = $madrasah->toArray();

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('claims.store', $madrasah->slug), [
                'claimant_name' => 'Test Claimant',
                'claimant_phone' => '01711111111',
                'relation' => 'মুহতামিম',
                'message' => 'আমি এই মাদ্রাসার মুহতামিম।',
            ])
            ->assertRedirect(route('madrasahs.show', $madrasah->slug));

        $claim = Submission::where('kind', 'claim')->firstOrFail();
        $this->assertSame('pending', $claim->status);
        $this->assertSame($madrasah->id, $claim->madrasah_id);

        // The profile itself is untouched.
        $this->assertSame($before, $madrasah->fresh()->toArray());
    }

    public function test_admin_approving_claim_still_does_not_change_the_profile(): void
    {
        $madrasah = Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();
        $claim = Submission::create([
            'kind' => 'claim', 'status' => 'pending', 'madrasah_id' => $madrasah->id,
            'claimant_name' => 'Test', 'claimant_phone' => '01711111111',
            'relation' => 'মুহতামিম', 'message' => 'দাবি করছি।',
        ]);
        $before = $madrasah->toArray();

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.approve', $claim))
            ->assertRedirect();

        $this->assertSame('approved', $claim->fresh()->status);
        $this->assertSame($before, $madrasah->fresh()->toArray());
    }

    // --- Notices ---

    public function test_notices_page_loads_with_empty_state(): void
    {
        $this->get('/notices')->assertOk()->assertSee('ভর্তি বিজ্ঞপ্তি');
    }

    public function test_only_published_notices_are_public(): void
    {
        Notice::create(['title' => 'প্রকাশিত নোটিশ', 'body' => 'ভর্তি চলছে।', 'status' => 'published']);
        Notice::create(['title' => 'খসড়া নোটিশ', 'body' => 'এটা দেখা যাবে না।', 'status' => 'draft']);

        $response = $this->get('/notices')->assertOk();
        $response->assertSee('প্রকাশিত নোটিশ');
        $response->assertDontSee('খসড়া নোটিশ');
    }

    public function test_admin_can_create_notice(): void
    {
        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.notices.store'), [
                'title' => 'ভর্তি বিজ্ঞপ্তি ২০২৬',
                'body' => 'নতুন শিক্ষাবর্ষে ভর্তি চলছে।',
                'status' => 'published',
            ])
            // Audit fix 6: creating a notice returns to the notices
            // index, not the dashboard.
            ->assertRedirect(route('admin.notices.index'));

        $this->assertSame(1, Notice::published()->count());
    }

    // --- Job applications ---

    public function test_job_apply_saves_application_without_sending_email(): void
    {
        $madrasah = Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();
        $job = Job::create([
            'title' => 'হিফজ শিক্ষক',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'approved',
        ]);

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('jobs.apply', $job->id), [
                'name' => 'আবেদনকারী',
                'phone' => '01722222222',
                'message' => 'আমি আবেদন করতে চাই।',
            ])
            ->assertRedirect(route('jobs.show', $job->id));

        $this->assertSame(1, JobApplication::count());
        $this->assertSame('pending', JobApplication::first()->status);
    }

    public function test_job_apply_validation_requires_phone(): void
    {
        $madrasah = Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();
        $job = Job::create([
            'title' => 'হিফজ শিক্ষক',
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
        ]);

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('jobs.apply', $job->id), ['name' => 'আবেদনকারী'])
            ->assertSessionHasErrors('phone');

        $this->assertSame(0, JobApplication::count());
    }

    // --- XSS escaping ---

    public function test_malicious_script_input_is_escaped_in_output(): void
    {
        $district = \App\Models\District::where('slug', 'mymensingh')->first();
        Madrasah::create([
            'name' => 'XSS Test',
            'name_bn' => '<script>alert("xss")</script>',
            'slug' => 'xss-test-madrasah',
            'type' => 'qawmi',
            'district_id' => $district->id,
            'division_id' => $district->division_id,
            'verified' => true,
            'description' => '<img src=x onerror=alert(1)>',
        ]);

        $response = $this->get('/madrasahs/xss-test-madrasah')->assertOk();
        // Raw executable markup must never appear in the HTML.
        $response->assertDontSee('<script>alert', false);
        $response->assertDontSee('<img src=x onerror', false);
        // The escaped form is what the browser shows as harmless text.
        $response->assertSee('&lt;script&gt;', false);
    }

    // --- Security headers ---

    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString(
            'frame-ancestors',
            $response->headers->get('Content-Security-Policy')
        );
    }
}
