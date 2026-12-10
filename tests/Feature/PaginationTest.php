<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Job;
use App\Models\Madrasah;
use App\Support\Numbers;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Frontend listing pagination (Moin's spec §9): 12 per page on
 * every public listing, "Showing X–Y of Z" in Bengali digits,
 * Previous/Next + page numbers, filters preserved in pagination
 * links, new search/filter resets to page 1, and page 1 canonical
 * is the clean URL (no page=1).
 */
class PaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function district(): District
    {
        return District::where('slug', 'mymensingh')->firstOrFail();
    }

    protected function makeMadrasah(string $name, array $overrides = []): Madrasah
    {
        return Madrasah::create(array_merge([
            'name' => $name,
            'name_bn' => $name,
            'slug' => \Illuminate\Support\Str::slug($name).'-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
        ], $overrides));
    }

    protected function rangeLine(int $from, int $to, int $total): string
    {
        return __('ui.counts.showing_range', [
            'from' => Numbers::format($from),
            'to' => Numbers::format($to),
            'total' => Numbers::format($total),
        ]);
    }

    public function test_madrasah_listing_is_12_per_page_with_a_range_line(): void
    {
        // 20 seeded madrasahs: page 1 shows 1–12, page 2 shows 13–20.
        $this->get('/madrasahs')->assertOk()
            ->assertSee($this->rangeLine(1, 12, 20), false)
            ->assertSee('?page=2', false);
        $this->get('/madrasahs?page=2')->assertOk()
            ->assertSee($this->rangeLine(13, 20, 20), false)
            ->assertSee('?page=1', false);
    }

    public function test_page_1_canonical_is_the_clean_url(): void
    {
        $this->get('/madrasahs')->assertOk()
            ->assertSee('<link rel="canonical" href="http://localhost/madrasahs">', false)
            ->assertDontSee('page=1');

        $this->get('/madrasahs?page=2')->assertOk()
            ->assertSee('<link rel="canonical" href="http://localhost/madrasahs">', false);
    }

    public function test_filters_are_preserved_in_pagination_links(): void
    {
        // 13 qawmi madrasahs in Mymensingh (12 + 1 extra page) so
        // the type filter has two pages to paginate through.
        for ($i = 1; $i <= 13; $i++) {
            $this->makeMadrasah('Filter Madrasah '.$i);
        }

        $response = $this->get('/madrasahs?type=qawmi')->assertOk();
        $response->assertSee('type=qawmi', false);
        // The page-2 link keeps the filter.
        $response->assertSee('type=qawmi&amp;page=2', false);

        // Page 2 still applies the filter (no Alia madrasah leaks in).
        $this->get('/madrasahs?type=qawmi&page=2')->assertOk()
            ->assertDontSee('তামিরুল মিল্লাত');
    }

    public function test_district_page_is_12_per_page(): void
    {
        // Mymensingh has 3 seeded madrasahs; add 11 more (14 total).
        for ($i = 1; $i <= 11; $i++) {
            $this->makeMadrasah('Mymensingh Madrasah '.$i);
        }

        $this->get('/jela/mymensingh')->assertOk()
            ->assertSee($this->rangeLine(1, 12, 14), false);
        $this->get('/jela/mymensingh?page=2')->assertOk()
            ->assertSee($this->rangeLine(13, 14, 14), false);
    }

    public function test_jobs_listing_is_12_per_page(): void
    {
        $madrasah = Madrasah::where('verified', true)->firstOrFail();
        for ($i = 1; $i <= 13; $i++) {
            Job::create([
                'madrasah_id' => $madrasah->id,
                'title' => 'Job '.$i,
                'category' => 'হিফজ শিক্ষক',
                'status' => 'approved',
                'deadline' => now()->addMonth(),
            ]);
        }

        $this->get('/chakri')->assertOk()
            ->assertSee($this->rangeLine(1, 12, 13), false);
        $this->get('/chakri?page=2')->assertOk()
            ->assertSee($this->rangeLine(13, 13, 13), false);
    }
}
