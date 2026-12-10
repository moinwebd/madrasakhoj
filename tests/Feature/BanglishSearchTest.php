<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Job;
use App\Models\Madrasah;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Banglish (romanized Bengali) search (Moin, 10 Dec 2026).
 *
 * The old search was one LIKE on the whole query, so "markazun
 * nur" found nothing (stored "Markazun-Nur"), "qawmi"/"mohila"
 * found nothing (type/gender live in their own columns),
 * "madrasha" found nothing (stored "Madrasah"), and "ময়মনসিংহ"
 * found nothing (the district name is not in any name/address).
 * All of those are acceptance cases below, on seeded data.
 */
class BanglishSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function hathazari(): Madrasah
    {
        return Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();
    }

    protected function markazunNur(): Madrasah
    {
        return Madrasah::where('slug', 'markazun-nur-madrasah')->firstOrFail();
    }

    protected function tamirulMillat(): Madrasah
    {
        return Madrasah::where('slug', 'tamirul-millat-kamil-madrasah')->firstOrFail();
    }

    protected function govtAliaDhaka(): Madrasah
    {
        return Madrasah::where('slug', 'government-madrasah-e-alia-dhaka')->firstOrFail();
    }

    protected function sylhetAlia(): Madrasah
    {
        return Madrasah::where('slug', 'sylhet-government-alia-madrasah')->firstOrFail();
    }

    protected function hifzMadrasah(): Madrasah
    {
        return Madrasah::where('slug', 'jamia-mohammadia-tahfijul-quran')->firstOrFail();
    }

    protected function profileLink(Madrasah $madrasah): string
    {
        return '/madrasahs/'.$madrasah->slug;
    }

    /** Paginated total for a listing response. */
    protected function total($response, string $key = 'madrasahs'): int
    {
        return $response->viewData($key)->total();
    }

    // --- Madrasah listing: the fixed cases ---

    public function test_banglish_space_matches_hyphenated_name(): void
    {
        $this->get('/madrasahs?q='.urlencode('markazun nur'))
            ->assertOk()
            ->assertSee($this->profileLink($this->markazunNur()), false)
            ->assertDontSee($this->profileLink($this->hathazari()), false);
    }

    public function test_banglish_type_word_filters_by_type(): void
    {
        $response = $this->get('/madrasahs?q=qawmi');

        $response->assertOk();
        $this->assertSame(7, $this->total($response));
        $response->assertSee($this->profileLink($this->hathazari()), false)
            ->assertDontSee($this->profileLink($this->markazunNur()), false)
            ->assertDontSee($this->profileLink($this->govtAliaDhaka()), false);
    }

    public function test_banglish_gender_word_filters_by_gender(): void
    {
        $response = $this->get('/madrasahs?q=mohila');

        $response->assertOk();
        $this->assertSame(1, $this->total($response));
        $response->assertSee($this->profileLink($this->markazunNur()), false)
            ->assertDontSee($this->profileLink($this->hathazari()), false);
    }

    public function test_spelling_variant_matches(): void
    {
        $response = $this->get('/madrasahs?q=madrasha');

        $response->assertOk();
        $this->assertSame(14, $this->total($response));
        // Hathazari's Latin name has no "Madrasah" in it
        // ("Al-Jamiatul Ahlia Darul Ulum Moinul Islam, Hathazari"),
        // so it is correctly NOT in the 14 — Markazun-Nur is.
        $response->assertSee($this->profileLink($this->markazunNur()), false)
            ->assertDontSee($this->profileLink($this->hathazari()), false);
    }

    public function test_place_plus_type_tokens_combine(): void
    {
        $response = $this->get('/madrasahs?q='.urlencode('dhaka alia'));

        $response->assertOk();
        $this->assertSame(3, $this->total($response));
        $response->assertSee($this->profileLink($this->tamirulMillat()), false)
            ->assertSee($this->profileLink($this->govtAliaDhaka()), false)
            ->assertDontSee($this->profileLink($this->hathazari()), false)
            ->assertDontSee($this->profileLink($this->sylhetAlia()), false);
    }

    public function test_bengali_district_name_finds_the_district(): void
    {
        $response = $this->get('/madrasahs?q='.urlencode('ময়মনসিংহ'));

        $response->assertOk();
        $this->assertSame(3, $this->total($response));
        $response->assertSee($this->profileLink($this->markazunNur()), false)
            ->assertDontSee($this->profileLink($this->hathazari()), false);
    }

    public function test_banglish_upazila_name_finds_the_upazila(): void
    {
        $response = $this->get('/madrasahs?q=fulbaria');

        $response->assertOk();
        $this->assertSame(1, $this->total($response));
        $response->assertSee($this->profileLink($this->markazunNur()), false)
            ->assertDontSee($this->profileLink($this->hathazari()), false);
    }

    public function test_hifz_word_finds_the_hifz_madrasah(): void
    {
        $response = $this->get('/madrasahs?q=hifz');

        $response->assertOk();
        $this->assertSame(1, $this->total($response));
        $response->assertSee($this->profileLink($this->hifzMadrasah()), false)
            ->assertDontSee($this->profileLink($this->hathazari()), false);
    }

    public function test_level_word_filters_by_level(): void
    {
        $response = $this->get('/madrasahs?q=kamil');

        $response->assertOk();
        $this->assertSame(8, $this->total($response));
        $response->assertSee($this->profileLink($this->tamirulMillat()), false)
            ->assertDontSee($this->profileLink($this->hathazari()), false);
    }

    public function test_nonsense_query_returns_empty_list(): void
    {
        $response = $this->get('/madrasahs?q=zxqvkj');

        $response->assertOk();
        $this->assertSame(0, $this->total($response));
    }

    // --- Madrasah listing: regressions (old behavior preserved) ---

    public function test_previously_working_queries_still_work(): void
    {
        $this->assertSame(1, $this->total($this->get('/madrasahs?q=hathazari')));
        $this->assertSame(3, $this->total($this->get('/madrasahs?q=mymensingh')));
        $this->assertSame(14, $this->total($this->get('/madrasahs?q=madrasa')));
        $this->assertSame(1, $this->total($this->get('/madrasahs?q='.urlencode('হাটহাজারী'))));
        $this->assertSame(1, $this->total($this->get('/madrasahs?q=markazun-nur')));
    }

    public function test_placeholder_says_banglish_works(): void
    {
        $this->get('/madrasahs?q=x')->assertOk()->assertSee('বাংলিশেও চলবে', false);
        $this->get('/chakri')->assertOk()->assertSee('বাংলিশেও চলবে', false);
    }

    // --- Jobs search ---

    protected function district(string $slug = 'mymensingh'): District
    {
        return District::where('slug', $slug)->firstOrFail();
    }

    protected function makeMadrasah(array $overrides = []): Madrasah
    {
        $district = $overrides['district'] ?? $this->district();
        unset($overrides['district']);

        return Madrasah::create(array_merge([
            'name' => 'Test Madrasah Banglish',
            'name_bn' => 'টেস্ট মাদ্রাসা বাংলিশ',
            'slug' => 'test-madrasah-banglish-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $district->id,
            'division_id' => $district->division_id,
            'verified' => true,
        ], $overrides));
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

    protected function jobTotal($response): int
    {
        return $this->total($response, 'jobs');
    }

    public function test_job_search_by_category_word(): void
    {
        $madrasah = $this->makeMadrasah();
        $muhtamimJob = $this->makeJob($madrasah, ['title' => 'মুহতামিম আবশ্যক', 'category' => 'muhtamim']);
        $cookJob = $this->makeJob($madrasah, ['title' => 'বাবুর্চি আবশ্যক', 'category' => 'cook']);

        $response = $this->get('/chakri?q=muhtamim');
        $response->assertOk()
            ->assertSee($muhtamimJob->title)
            ->assertDontSee($cookJob->title);
        $this->assertSame(1, $this->jobTotal($response));
    }

    public function test_job_search_by_banglish_category_word(): void
    {
        $madrasah = $this->makeMadrasah();
        $cookJob = $this->makeJob($madrasah, ['title' => 'বাবুর্চি আবশ্যক', 'category' => 'cook']);
        $otherJob = $this->makeJob($madrasah, ['title' => 'মুহতামিম আবশ্যক', 'category' => 'muhtamim']);

        $response = $this->get('/chakri?q=baburchi');
        $response->assertOk()
            ->assertSee($cookJob->title)
            ->assertDontSee($otherJob->title);
    }

    public function test_job_search_hifz_finds_hifz_teacher_job(): void
    {
        $madrasah = $this->makeMadrasah();
        $hifzJob = $this->makeJob($madrasah, ['title' => 'Hifz Teacher Needed', 'category' => 'hifz_teacher']);
        $otherJob = $this->makeJob($madrasah, ['title' => 'বাবুর্চি আবশ্যক', 'category' => 'cook']);

        $response = $this->get('/chakri?q=hifz');
        $response->assertOk()
            ->assertSee($hifzJob->title)
            ->assertDontSee($otherJob->title);
    }

    public function test_job_search_by_place_and_type_words(): void
    {
        $mym = $this->makeMadrasah();
        $dhaka = $this->makeMadrasah(['district' => $this->district('dhaka'), 'slug' => 'test-dhaka-'.uniqid()]);
        $jobMym = $this->makeJob($mym, ['title' => 'ময়মনসিংহের চাকরি']);
        $jobDhaka = $this->makeJob($dhaka, ['title' => 'ঢাকার চাকরি']);

        $this->get('/chakri?q=dhaka')->assertOk()
            ->assertSee($jobDhaka->title)
            ->assertDontSee($jobMym->title);

        // Both madrasahs are qawmi; a non-qawmi job must not match.
        $alia = $this->makeMadrasah(['type' => 'alia', 'slug' => 'test-alia-'.uniqid()]);
        $jobAlia = $this->makeJob($alia, ['title' => 'আলিয়ার চাকরি']);
        $this->get('/chakri?q=qawmi')->assertOk()
            ->assertSee($jobMym->title)
            ->assertSee($jobDhaka->title)
            ->assertDontSee($jobAlia->title);
    }

    public function test_job_search_tokens_match_madrasah_name(): void
    {
        $job = $this->makeJob($this->markazunNur(), ['title' => 'শিক্ষক আবশ্যক']);
        $other = $this->makeJob($this->hathazari(), ['title' => 'অন্য চাকরি']);

        $this->get('/chakri?q='.urlencode('markazun nur'))->assertOk()
            ->assertSee($job->title)
            ->assertDontSee($other->title);
    }
}
