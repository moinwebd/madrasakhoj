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
use Tests\TestCase;

class RepJobsTableTest extends TestCase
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
            'name' => 'Test Madrasah Jobs Table',
            'name_bn' => 'টেস্ট মাদ্রাসা চাকরি টেবিল',
            'slug' => 'test-madrasah-jobs-table-'.uniqid(),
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
        $user ??= $this->makeUser('rep-table-'.$madrasah->id.'@example.com');
        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $this->admin()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }

    protected function makeJob(Madrasah $madrasah, string $title, string $status, ?string $deadline = null): Job
    {
        return Job::create([
            'madrasah_id' => $madrasah->id,
            'title' => $title,
            'type' => 'হিফজ শিক্ষক',
            'description' => 'অভিজ্ঞ শিক্ষক প্রয়োজন।',
            'vacancies' => 1,
            'deadline' => $deadline ?? now()->addMonth()->toDateString(),
            'contact' => '01711111111',
            'status' => $status,
        ]);
    }

    public function test_index_renders_jobs_as_a_table_with_column_headers(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->makeJob($madrasah, 'হিফজ শিক্ষক আবশ্যক', 'approved');
        $this->makeJob($madrasah, 'অফিস সহকারী আবশ্যক', 'pending');

        $this->actingAs($rep)->get(route('rep.jobs.index', $madrasah))
            ->assertOk()
            ->assertSee('<table', false)
            ->assertSee('tbl-wrap', false)
            ->assertSee(__('ui.rep.jobs_col_title'))
            ->assertSee(__('ui.rep.jobs_col_status'))
            ->assertSee(__('ui.rep.jobs_col_deadline'))
            ->assertSee(__('ui.rep.jobs_col_created'))
            ->assertSee(__('ui.rep.jobs_col_actions'))
            ->assertSee('হিফজ শিক্ষক আবশ্যক')
            ->assertSee('অফিস সহকারী আবশ্যক')
            ->assertSee(route('rep.jobs.create', $madrasah));
    }

    public function test_status_badges_show_for_approved_pending_and_rejected_jobs(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->makeJob($madrasah, 'হিফজ শিক্ষক আবশ্যক', 'approved');
        $this->makeJob($madrasah, 'অফিস সহকারী আবশ্যক', 'pending');
        $this->makeJob($madrasah, 'রাঁধুনি আবশ্যক', 'rejected');

        $this->actingAs($rep)->get(route('rep.jobs.index', $madrasah))
            ->assertOk()
            ->assertSee('badge-approved', false)
            ->assertSee('badge-pending', false)
            ->assertSee('badge-rejected', false)
            ->assertSee(__('ui.status.approved'))
            ->assertSee(__('ui.status.pending'))
            ->assertSee(__('ui.status.rejected'));
    }

    public function test_action_icons_render_for_approved_and_pending_jobs(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $approved = $this->makeJob($madrasah, 'হিফজ শিক্ষক আবশ্যক', 'approved');
        $pending = $this->makeJob($madrasah, 'অফিস সহকারী আবশ্যক', 'pending');

        $response = $this->actingAs($rep)->get(route('rep.jobs.index', $madrasah));

        $response->assertOk()
            // Eye icon (view) only for the approved job.
            ->assertSee(route('jobs.show', $approved->id))
            ->assertSee(__('ui.rep.view_job'))
            ->assertDontSee(route('jobs.show', $pending->id))
            // Edit icon for both jobs.
            ->assertSee(route('rep.jobs.edit', [$madrasah, $approved]))
            ->assertSee(route('rep.jobs.edit', [$madrasah, $pending]))
            ->assertSee(__('ui.common.edit'))
            // Delete icon (with confirm) for both jobs.
            ->assertSee(route('rep.jobs.destroy', [$madrasah, $approved]))
            ->assertSee(route('rep.jobs.destroy', [$madrasah, $pending]))
            ->assertSee(__('ui.common.delete'))
            ->assertSee(__('ui.rep.job_delete_confirm'));
    }

    public function test_empty_state_renders_without_a_table(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->get(route('rep.jobs.index', $madrasah))
            ->assertOk()
            ->assertSee(__('ui.rep.no_jobs'))
            ->assertDontSee('<table', false)
            ->assertSee(route('rep.jobs.create', $madrasah));
    }
}
