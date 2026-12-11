<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Job;
use App\Models\Madrasah;
use App\Models\Upazila;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cascading location selects (11 Dec 2026): Division -> District ->
 * Upazila, driven by data-cascade-parent / data-parent attributes
 * in the rendered HTML and resources/js/cascade.js. The server
 * still renders every option (JS hides the ones outside the chosen
 * parent) and the existing cross-field validation still applies,
 * so these tests pin the wiring + the server-side behaviour, not
 * the JavaScript itself.
 */
class CascadeTest extends TestCase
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

    protected function upazilaOf(District $district): Upazila
    {
        return Upazila::where('district_id', $district->id)->firstOrFail();
    }

    protected function makeMadrasah(array $overrides = []): Madrasah
    {
        $district = $overrides['district'] ?? $this->district();
        unset($overrides['district']);

        return Madrasah::create(array_merge([
            'name' => 'Test Madrasah Cascade',
            'name_bn' => 'টেস্ট মাদ্রাসা ক্যাসকেড',
            'slug' => 'test-madrasah-cascade-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $district->id,
            'division_id' => $district->division_id,
            'verified' => true,
        ], $overrides));
    }

    // --- Public listing filters ---

    public function test_listing_filters_carry_cascade_attributes(): void
    {
        $this->get('/madrasahs?district=mymensingh')
            ->assertOk()
            // District is a child of division; upazila of district.
            ->assertSee('data-cascade-parent="filter-division"', false)
            ->assertSee('data-cascade-parent="filter-district"', false)
            // District options map to their division slug...
            ->assertSee('data-parent="mymensingh"', false)
            ->assertSee('data-parent="chattogram"', false)
            // ...and upazila options to their district slug, so the
            // JS can show exactly the chosen district's upazilas.
            ->assertSee('ফুলবাড়িয়া')
            ->assertSee('হাটহাজারী');
    }

    public function test_listing_preselects_the_matching_upazila_after_reload(): void
    {
        $upazila = $this->upazilaOf($this->district());

        $this->get('/madrasahs?district=mymensingh&upazila='.$upazila->slug)
            ->assertOk()
            ->assertSee('<option value="'.$upazila->slug.'" data-parent="mymensingh" selected', false);
    }

    public function test_jobs_filters_carry_cascade_attributes(): void
    {
        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('data-cascade-parent="filter-division"', false)
            ->assertSee('data-cascade-parent="filter-district"', false)
            ->assertSee('data-parent="mymensingh"', false);
    }

    public function test_jobs_mismatched_upazila_is_ignored(): void
    {
        $madrasah = $this->makeMadrasah(['upazila_id' => $this->upazilaOf($this->district())->id]);
        $job = Job::create([
            'title' => 'ময়মনসিংহের ক্যাসকেড চাকরি',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'approved',
            'deadline' => now()->addMonth()->toDateString(),
        ]);
        // Hathazari belongs to Chattogram, not Mymensingh.
        $foreignUpazila = $this->upazilaOf($this->district('chattogram'));

        $this->get(route('jobs.index', ['district' => 'mymensingh', 'upazila' => $foreignUpazila->slug]))
            ->assertOk()
            ->assertSee($job->title);
    }

    // --- Entry forms ---

    public function test_registration_form_carries_cascade_attributes(): void
    {
        $mymensingh = $this->district();

        $this->get(route('rep.register'))
            ->assertOk()
            ->assertSee('data-cascade-parent="district_id"', false)
            ->assertSee('data-parent="'.$mymensingh->id.'"', false);
    }

    public function test_submission_form_carries_cascade_attributes(): void
    {
        $mymensingh = $this->district();

        $this->get(route('submissions.create'))
            ->assertOk()
            ->assertSee('data-cascade-parent="district_id"', false)
            ->assertSee('data-parent="'.$mymensingh->id.'"', false);
    }

    // --- Admin ---

    public function test_admin_edit_carries_cascade_attributes(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->actingAs($this->admin())
            ->get(route('admin.madrasahs.edit', $madrasah))
            ->assertOk()
            ->assertSee('data-cascade-parent="district_id"', false)
            ->assertSee('data-parent="'.$madrasah->district_id.'"', false);
    }

    public function test_admin_index_filters_carry_cascade_attributes(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.madrasahs.index'))
            ->assertOk()
            ->assertSee('data-cascade-parent="division"', false)
            ->assertSee('data-cascade-parent="district"', false)
            ->assertSee('data-parent="'.$this->district()->division_id.'"', false);
    }

    // --- Rep profile edit has no location selects to cascade ---

    public function test_rep_edit_form_has_no_location_selects(): void
    {
        // District / upazila are admin-only (the rep cannot change
        // them), so the rep edit form has no location selects and
        // nothing to cascade — verified so a future field addition
        // does not silently skip the cascade wiring.
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)
            ->get(route('rep.update-requests.create', $madrasah))
            ->assertOk()
            ->assertDontSee('data-cascade-parent');
    }

    protected function makeRep(Madrasah $madrasah): User
    {
        $user = User::factory()->create([
            'email' => 'rep-'.$madrasah->id.'@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'is_admin' => false,
        ]);
        \App\Models\MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $this->admin()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }
}
