<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Job;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RepJobTest extends TestCase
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
            'name' => 'Test Madrasah Job',
            'name_bn' => 'টেস্ট মাদ্রাসা চাকরি',
            'slug' => 'test-madrasah-job-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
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
        $user ??= $this->makeUser('rep-'.$madrasah->id.'@example.com');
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
            'salary_min' => '১৫০০০',
            'deadline' => now()->addMonth()->toDateString(),
            'contact' => '01711111111',
        ], $overrides);
    }

    // --- A: listing cards show the logo, never the cover ---

    public function test_listing_card_shows_logo_not_cover(): void
    {
        Storage::disk('public')->put('logos/test.webp', 'x');
        Storage::disk('public')->put('covers/test.webp', 'x');
        $madrasah = $this->makeMadrasah([
            'logo_image_path' => 'logos/test.webp',
            'cover_image_path' => 'covers/test.webp',
        ]);

        $response = $this->get('/madrasahs?q='.urlencode($madrasah->name_bn));

        $response->assertOk();
        $response->assertSee('logos/test.webp');
        $response->assertDontSee('covers/test.webp');
    }

    public function test_listing_card_without_logo_shows_default_icon(): void
    {
        $madrasah = $this->makeMadrasah();

        $response = $this->get('/madrasahs?q='.urlencode($madrasah->name_bn));

        $response->assertOk();
        $response->assertSee('data-logo-fallback', false);
    }

    public function test_profile_header_still_shows_cover_and_logo(): void
    {
        Storage::disk('public')->put('logos/test.webp', 'x');
        Storage::disk('public')->put('covers/test.webp', 'x');
        $madrasah = $this->makeMadrasah([
            'logo_image_path' => 'logos/test.webp',
            'cover_image_path' => 'covers/test.webp',
        ]);

        $response = $this->get(route('madrasahs.show', $madrasah->slug));

        $response->assertOk();
        $response->assertSee('logos/test.webp');
        $response->assertSee('covers/test.webp');
    }

    // --- C: rep job creation with admin approval ---

    public function test_rep_can_create_job_which_stays_pending_and_hidden(): void
    {
        Notification::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)
            ->post(route('rep.jobs.store', $madrasah), $this->jobPayload())
            ->assertRedirect(route('rep.dashboard', ['madrasah' => $madrasah->id]))
            ->assertSessionHas('success');

        $job = Job::firstOrFail();
        $this->assertSame('pending', $job->status);
        $this->assertSame($madrasah->id, $job->madrasah_id);
        $this->assertSame($madrasah->district_id, $job->district_id);
        $this->assertSame(2, $job->vacancies);
        $this->assertSame($rep->id, $job->created_by);

        // Pending jobs are invisible to the public.
        $this->get('/chakri')->assertDontSee('হিফজ শিক্ষক আবশ্যক');
        $this->get(route('jobs.show', $job->id))->assertNotFound();

        // The admin was notified.
        Notification::assertSentTo($this->admin(), \App\Notifications\MadrasaKhojNotification::class);
    }

    public function test_rep_job_validation_rejects_bad_input(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)
            ->post(route('rep.jobs.store', $madrasah), $this->jobPayload(['title' => '']))
            ->assertSessionHasErrors('title');

        $this->actingAs($rep)
            ->post(route('rep.jobs.store', $madrasah), $this->jobPayload(['vacancies' => 0]))
            ->assertSessionHasErrors('vacancies');

        $this->actingAs($rep)
            ->post(route('rep.jobs.store', $madrasah), $this->jobPayload(['deadline' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('deadline');

        $this->assertSame(0, Job::count());
    }

    public function test_rep_cannot_create_job_for_another_madrasah(): void
    {
        $mine = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'test-madrasah-other-'.uniqid(), 'name_bn' => 'টেস্ট মাদ্রাসা অন্য']);
        $rep = $this->makeRep($mine);

        $this->actingAs($rep)
            ->post(route('rep.jobs.store', $other), $this->jobPayload())
            ->assertForbidden();

        $this->assertSame(0, Job::count());
    }

    public function test_guest_cannot_create_job(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->post(route('rep.jobs.store', $madrasah), $this->jobPayload())
            ->assertRedirect(route('login'));

        $this->assertSame(0, Job::count());
    }

    public function test_admin_approving_rep_job_publishes_it_and_notifies_rep(): void
    {
        Notification::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.jobs.store', $madrasah), $this->jobPayload());
        $job = Job::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.jobs.approve', $job))
            ->assertRedirect();

        $this->assertSame('approved', $job->fresh()->status);
        $this->get('/chakri')->assertSee('হিফজ শিক্ষক আবশ্যক');
        // Vacancies render in Bengali digits (locale bn): 2 → ২.
        $this->get(route('jobs.show', $job->id))->assertOk()->assertSee('২');

        Notification::assertSentTo($rep, \App\Notifications\MadrasaKhojNotification::class);
    }

    public function test_admin_rejecting_rep_job_keeps_it_hidden_and_notifies_rep(): void
    {
        Notification::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.jobs.store', $madrasah), $this->jobPayload());
        $job = Job::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.jobs.reject', $job))
            ->assertRedirect();

        $this->assertSame('rejected', $job->fresh()->status);
        $this->get('/chakri')->assertDontSee('হিফজ শিক্ষক আবশ্যক');
        $this->get(route('jobs.show', $job->id))->assertNotFound();

        Notification::assertSentTo($rep, \App\Notifications\MadrasaKhojNotification::class);
    }

    public function test_rep_dashboard_lists_their_jobs(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.jobs.store', $madrasah), $this->jobPayload());

        $this->actingAs($rep)->get(route('rep.dashboard', ['madrasah' => $madrasah->id]))
            ->assertOk()
            ->assertSee('হিফজ শিক্ষক আবশ্যক')
            ->assertSee(route('rep.jobs.create', $madrasah));
    }

    // --- D: rep job edit / delete (Moin, 10 Dec 2026) ---

    public function test_rep_can_edit_a_pending_job_and_it_stays_pending(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.jobs.store', $madrasah), $this->jobPayload());
        $job = Job::firstOrFail();

        $this->actingAs($rep)->get(route('rep.jobs.edit', [$madrasah, $job]))
            ->assertOk()->assertSee('হিফজ শিক্ষক আবশ্যক');

        $this->actingAs($rep)
            ->put(route('rep.jobs.update', [$madrasah, $job]), $this->jobPayload(['title' => 'নূরানী শিক্ষক আবশ্যক']))
            ->assertRedirect(route('rep.dashboard', ['madrasah' => $madrasah->id]));

        $this->assertSame('pending', $job->fresh()->status);
        $this->assertSame('নূরানী শিক্ষক আবশ্যক', $job->fresh()->title);
    }

    public function test_rep_editing_an_approved_job_sends_it_back_to_pending(): void
    {
        Notification::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.jobs.store', $madrasah), $this->jobPayload());
        $job = Job::firstOrFail();
        $this->actingAs($this->admin())->post(route('admin.jobs.approve', $job));
        $this->assertSame('approved', $job->fresh()->status);

        $this->actingAs($rep)
            ->put(route('rep.jobs.update', [$madrasah, $job]), $this->jobPayload(['title' => 'নূরানী শিক্ষক আবশ্যক']))
            ->assertRedirect(route('rep.dashboard', ['madrasah' => $madrasah->id]));

        // Back to pending: the changed text must be re-approved.
        $this->assertSame('pending', $job->fresh()->status);
        $this->get('/chakri')->assertDontSee('নূরানী শিক্ষক আবশ্যক');

        // Admins are told a re-approval is waiting.
        Notification::assertSentTo($this->admin(), \App\Notifications\MadrasaKhojNotification::class);
    }

    public function test_rep_can_delete_their_own_job(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.jobs.store', $madrasah), $this->jobPayload());
        $job = Job::firstOrFail();

        $this->actingAs($rep)
            ->delete(route('rep.jobs.destroy', [$madrasah, $job]))
            ->assertRedirect(route('rep.dashboard', ['madrasah' => $madrasah->id]));

        $this->assertDatabaseMissing('madrasah_jobs', ['id' => $job->id]);
    }

    public function test_rep_cannot_edit_or_delete_another_madrasahs_job(): void
    {
        $mine = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'test-madrasah-other-'.uniqid(), 'name_bn' => 'টেস্ট মাদ্রাসা অন্য']);
        $rep = $this->makeRep($mine);
        $otherRep = $this->makeRep($other);

        $this->actingAs($otherRep)->post(route('rep.jobs.store', $other), $this->jobPayload());
        $job = Job::firstOrFail();

        $this->actingAs($rep)->get(route('rep.jobs.edit', [$mine, $job]))->assertForbidden();
        $this->actingAs($rep)
            ->put(route('rep.jobs.update', [$mine, $job]), $this->jobPayload())
            ->assertForbidden();
        $this->actingAs($rep)
            ->delete(route('rep.jobs.destroy', [$mine, $job]))
            ->assertForbidden();

        $this->assertDatabaseHas('madrasah_jobs', ['id' => $job->id]);
    }

    public function test_guest_cannot_edit_a_job(): void
    {
        // The job is made directly (actingAs persists inside a test,
        // so creating it through the controller would leave the rep
        // logged in for the guest check below).
        $madrasah = $this->makeMadrasah();
        $job = Job::create([
            'title' => 'হিফজ শিক্ষক আবশ্যক',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'pending',
        ]);

        $this->get(route('rep.jobs.edit', [$madrasah, $job]))->assertRedirect(route('login'));
    }
}
