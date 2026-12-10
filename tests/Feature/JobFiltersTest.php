<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Job;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\Upazila;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Jobs page filters (Moin, 10 Dec 2026): area (division → district →
 * upazila), category, text search, salary-mentioned; type-aware job
 * titles (Qawmi vs Alia terminology); expired jobs auto-hide; the
 * "deadline approaching" badge; qualification + gender-branch note.
 */
class JobFiltersTest extends TestCase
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
        $district = $overrides['district'] ?? $this->district();
        unset($overrides['district']);

        return Madrasah::create(array_merge([
            'name' => 'Test Madrasah Jobs',
            'name_bn' => 'টেস্ট মাদ্রাসা চাকরি',
            'slug' => 'test-madrasah-jobs-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $district->id,
            'division_id' => $district->division_id,
            'verified' => true,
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

    protected function makeJob(Madrasah $madrasah, array $overrides = []): Job
    {
        return Job::create(array_merge([
            'title' => 'শিক্ষক আবশ্যক '.uniqid(),
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'approved',
            'deadline' => now()->addMonth()->toDateString(),
        ], $overrides));
    }

    // --- Area filters ---

    public function test_filter_by_division(): void
    {
        $mym = $this->makeMadrasah();
        $dhaka = $this->makeMadrasah(['district' => $this->district('dhaka'), 'slug' => 'test-dhaka-'.uniqid()]);
        $jobMym = $this->makeJob($mym, ['title' => 'ময়মনসিংহের চাকরি']);
        $jobDhaka = $this->makeJob($dhaka, ['title' => 'ঢাকার চাকরি']);

        $response = $this->get(route('jobs.index', ['division' => 'mymensingh']));

        $response->assertOk();
        $response->assertSee($jobMym->title);
        $response->assertDontSee($jobDhaka->title);
    }

    public function test_filter_by_district(): void
    {
        $mym = $this->makeMadrasah();
        $dhaka = $this->makeMadrasah(['district' => $this->district('dhaka'), 'slug' => 'test-dhaka-'.uniqid()]);
        $jobMym = $this->makeJob($mym, ['title' => 'ময়মনসিংহ জেলার চাকরি']);
        $jobDhaka = $this->makeJob($dhaka, ['title' => 'ঢাকা জেলার চাকরি']);

        $response = $this->get(route('jobs.index', ['district' => 'mymensingh']));

        $response->assertOk();
        $response->assertSee($jobMym->title);
        $response->assertDontSee($jobDhaka->title);
    }

    public function test_filter_by_upazila(): void
    {
        $district = $this->district();
        $upazila = Upazila::where('district_id', $district->id)->firstOrFail();
        $otherUpazila = Upazila::where('district_id', $district->id)->where('id', '!=', $upazila->id)->first();

        $inUpazila = $this->makeMadrasah(['upazila_id' => $upazila->id]);
        $jobIn = $this->makeJob($inUpazila, ['title' => 'উপজেলার ভেতরের চাকরি']);
        $jobOut = null;
        if ($otherUpazila) {
            $outside = $this->makeMadrasah(['upazila_id' => $otherUpazila->id, 'slug' => 'test-out-'.uniqid()]);
            $jobOut = $this->makeJob($outside, ['title' => 'অন্য উপজেলার চাকরি']);
        }
        $noUpazila = $this->makeMadrasah(['slug' => 'test-noup-'.uniqid()]);
        $jobNoUpazila = $this->makeJob($noUpazila, ['title' => 'উপজেলা ছাড়া চাকরি']);

        $response = $this->get(route('jobs.index', [
            'district' => $district->slug, 'upazila' => $upazila->slug,
        ]));

        $response->assertOk();
        $response->assertSee($jobIn->title);
        $response->assertDontSee($jobNoUpazila->title);
        if ($jobOut) {
            $response->assertDontSee($jobOut->title);
        }
    }

    public function test_mismatched_child_filter_is_ignored(): void
    {
        // District from another division: the district filter is
        // ignored, so the division's jobs still show.
        $mym = $this->makeMadrasah();
        $jobMym = $this->makeJob($mym, ['title' => 'ময়মনসিংহ বিভাগের চাকরি']);

        $response = $this->get(route('jobs.index', [
            'division' => 'mymensingh', 'district' => 'dhaka',
        ]));

        $response->assertOk();
        $response->assertSee($jobMym->title);
    }

    // --- Category filter + counts ---

    public function test_filter_by_category(): void
    {
        $madrasah = $this->makeMadrasah();
        $cook = $this->makeJob($madrasah, ['title' => 'বাবুর্চি আবশ্যক', 'category' => 'cook']);
        $teacher = $this->makeJob($madrasah, ['title' => 'শিক্ষক আবশ্যক', 'category' => 'hifz_teacher']);

        $response = $this->get(route('jobs.index', ['category' => 'cook']));

        $response->assertOk();
        $response->assertSee($cook->title);
        $response->assertDontSee($teacher->title);
    }

    public function test_unknown_category_is_ignored(): void
    {
        $madrasah = $this->makeMadrasah();
        $job = $this->makeJob($madrasah, ['title' => 'সাধারণ চাকরি', 'category' => 'cook']);

        $this->get(route('jobs.index', ['category' => 'bogus']))
            ->assertOk()
            ->assertSee($job->title);
    }

    public function test_combined_area_and_category_filters(): void
    {
        $mym = $this->makeMadrasah();
        $dhaka = $this->makeMadrasah(['district' => $this->district('dhaka'), 'slug' => 'test-dhaka-'.uniqid()]);
        $wanted = $this->makeJob($mym, ['title' => 'ময়মনসিংহের বাবুর্চি', 'category' => 'cook']);
        $wrongArea = $this->makeJob($dhaka, ['title' => 'ঢাকার বাবুর্চি', 'category' => 'cook']);
        $wrongCategory = $this->makeJob($mym, ['title' => 'ময়মনসিংহের শিক্ষক', 'category' => 'hifz_teacher']);

        $response = $this->get(route('jobs.index', ['district' => 'mymensingh', 'category' => 'cook']));

        $response->assertOk();
        $response->assertSee($wanted->title);
        $response->assertDontSee($wrongArea->title);
        $response->assertDontSee($wrongCategory->title);
    }

    public function test_category_counts_follow_the_area_filter(): void
    {
        $mym = $this->makeMadrasah();
        $dhaka = $this->makeMadrasah(['district' => $this->district('dhaka'), 'slug' => 'test-dhaka-'.uniqid()]);
        $this->makeJob($mym, ['title' => 'বাবুর্চি এক', 'category' => 'cook']);
        $this->makeJob($mym, ['title' => 'বাবুর্চি দুই', 'category' => 'cook']);
        $this->makeJob($dhaka, ['title' => 'ঢাকার বাবুর্চি', 'category' => 'cook']);
        $this->makeJob($mym, ['title' => 'হিসাবরক্ষক', 'category' => 'accountant']);

        $response = $this->get(route('jobs.index', ['district' => 'mymensingh']));

        $response->assertOk();
        // Two cooks in Mymensingh, one accountant; Dhaka's cook is
        // outside the area filter and must not count.
        $response->assertSee('বাবুর্চি (২)');
        $response->assertSee('হিসাবরক্ষক (১)');
    }

    // --- Search + salary filter ---

    public function test_text_search_matches_title_and_madrasah_name(): void
    {
        $madrasah = $this->makeMadrasah(['name_bn' => 'আল-হিদায়া মাদ্রাসা']);
        $byTitle = $this->makeJob($madrasah, ['title' => 'হিফজ শিক্ষক আবশ্যক']);
        $byMadrasah = $this->makeJob($madrasah, ['title' => 'অন্য পদ']);
        $unrelated = $this->makeJob($this->makeMadrasah(['slug' => 'test-unrel-'.uniqid()]), ['title' => 'সম্পূর্ণ অন্য চাকরি']);

        $response = $this->get(route('jobs.index', ['q' => 'হিফজ']));
        $response->assertOk()->assertSee($byTitle->title)->assertDontSee($unrelated->title);

        $response = $this->get(route('jobs.index', ['q' => 'হিদায়া']));
        $response->assertOk()->assertSee($byMadrasah->title)->assertDontSee($unrelated->title);
    }

    public function test_salary_mentioned_filter(): void
    {
        $madrasah = $this->makeMadrasah();
        $withSalary = $this->makeJob($madrasah, ['title' => 'বেতনসহ চাকরি', 'salary_min' => '১৫০০০']);
        $withoutSalary = $this->makeJob($madrasah, ['title' => 'বেতন ছাড়া চাকরি']);

        $response = $this->get(route('jobs.index', ['has_salary' => '1']));

        $response->assertOk();
        $response->assertSee($withSalary->title);
        $response->assertDontSee($withoutSalary->title);
    }

    // --- Expiry + deadline badge ---

    public function test_expired_job_is_hidden_from_list_detail_and_apply(): void
    {
        $madrasah = $this->makeMadrasah();
        $expired = $this->makeJob($madrasah, [
            'title' => 'মেয়াদোত্তীর্ণ চাকরি',
            'deadline' => now()->subDay()->toDateString(),
        ]);
        $live = $this->makeJob($madrasah, ['title' => 'চলমান চাকরি']);

        $this->get(route('jobs.index'))->assertOk()
            ->assertSee($live->title)->assertDontSee($expired->title);
        $this->get(route('jobs.show', $expired->id))->assertNotFound();
        $this->get(route('jobs.show', $live->id))->assertOk();
        $this->post(route('jobs.apply', $expired->id), [
            'name' => 'আবেদনকারী', 'phone' => '01700000000',
        ])->assertNotFound();
    }

    public function test_deadline_soon_badge_only_within_seven_days(): void
    {
        $madrasah = $this->makeMadrasah();
        $soon = $this->makeJob($madrasah, ['title' => 'শীঘ্রই শেষ', 'deadline' => now()->addDays(3)->toDateString()]);
        $later = $this->makeJob($madrasah, ['title' => 'অনেক দেরি', 'deadline' => now()->addDays(30)->toDateString()]);
        $noDeadline = $this->makeJob($madrasah, ['title' => 'তারিখ নেই', 'deadline' => null]);

        $response = $this->get(route('jobs.index'));
        $response->assertOk();
        $response->assertSee(__('ui.jobs.deadline_soon'));

        $this->get(route('jobs.show', $soon->id))->assertOk()
            ->assertSee(__('ui.jobs.deadline_soon'));
        $this->get(route('jobs.show', $later->id))->assertOk()
            ->assertDontSee(__('ui.jobs.deadline_soon'));
        $this->get(route('jobs.show', $noDeadline->id))->assertOk()
            ->assertDontSee(__('ui.jobs.deadline_soon'));
    }

    // --- Type-aware titles in the rep form ---

    public function test_rep_form_offers_type_appropriate_categories(): void
    {
        $alia = $this->makeMadrasah(['type' => 'alia', 'slug' => 'test-alia-'.uniqid()]);
        $qawmi = $this->makeMadrasah(['type' => 'qawmi', 'slug' => 'test-qawmi-'.uniqid()]);
        $aliaRep = $this->makeRep($alia);
        $qawmiRep = $this->makeRep($qawmi);

        $aliaPage = $this->actingAs($aliaRep)->get(route('rep.jobs.create', $alia));
        $aliaPage->assertOk();
        $aliaPage->assertSee('value="principal"', false);
        $aliaPage->assertSee('value="superintendent"', false);
        $aliaPage->assertDontSee('value="muhtamim"', false);
        $aliaPage->assertSee('value="cook"', false);

        $qawmiPage = $this->actingAs($qawmiRep)->get(route('rep.jobs.create', $qawmi));
        $qawmiPage->assertOk();
        $qawmiPage->assertSee('value="muhtamim"', false);
        $qawmiPage->assertSee('value="shaykhul_hadith"', false);
        $qawmiPage->assertDontSee('value="principal"', false);
        $qawmiPage->assertSee('value="cook"', false);
    }

    public function test_invalid_category_for_the_madrasah_type_is_rejected(): void
    {
        Notification::fake();
        $alia = $this->makeMadrasah(['type' => 'alia', 'slug' => 'test-alia-'.uniqid()]);
        $rep = $this->makeRep($alia);

        $this->actingAs($rep)->post(route('rep.jobs.store', $alia), [
            'title' => 'মুহতামিম আবশ্যক',
            'category' => 'muhtamim', // Qawmi title — not offered for Alia
            'deadline' => now()->addMonth()->toDateString(),
        ])->assertSessionHasErrors('category');

        $this->assertDatabaseCount('madrasah_jobs', 0);
    }

    public function test_qualification_and_gender_save_and_display(): void
    {
        Notification::fake();
        $madrasah = $this->makeMadrasah(['type' => 'qawmi']);
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.jobs.store', $madrasah), [
            'title' => 'মহিলা শাখার হিফজ শিক্ষিকা আবশ্যক',
            'category' => 'hifz_teacher',
            'qualification' => 'হিফজ সম্পন্ন',
            'gender_requirement' => 'female',
            'salary_min' => '১২০০০',
            'deadline' => now()->addMonth()->toDateString(),
        ])->assertRedirect();

        $job = Job::firstOrFail();
        $this->assertSame('hifz_teacher', $job->category);
        $this->assertSame('হিফজ সম্পন্ন', $job->qualification);
        $this->assertSame('female', $job->gender_requirement);

        $this->actingAs($this->admin())->post(route('admin.jobs.approve', $job))->assertRedirect();

        $this->get(route('jobs.show', $job->id))->assertOk()
            ->assertSee('হিফজ শিক্ষক')
            ->assertSee('হিফজ সম্পন্ন')
            ->assertSee('শুধু মহিলা')
            ->assertSee('১২০০০');
    }

    public function test_job_without_category_has_no_category_badge(): void
    {
        $madrasah = $this->makeMadrasah();
        $job = $this->makeJob($madrasah, ['title' => 'শ্রেণি ছাড়া চাকরি', 'category' => null]);

        $this->get(route('jobs.show', $job->id))->assertOk()
            ->assertDontSee(__('ui.jobs.category'));
    }
}
