<?php

namespace Tests\Feature;

use App\Models\Madrasah;
use App\Models\Union;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Union pages + listing union filter (13 Dec 2026). */
class UnionPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function madrasahInUnion(Union $union, string $name, bool $verified = true): Madrasah
    {
        $upazila = $union->upazila;

        return Madrasah::create([
            'name' => $name, 'name_bn' => $name, 'slug' => 'test-'.uniqid(),
            'type' => 'qawmi', 'gender' => 'boys',
            'division_id' => $upazila->district->division_id,
            'district_id' => $upazila->district_id,
            'upazila_id' => $upazila->id, 'union_id' => $union->id,
            'verified' => $verified,
        ]);
    }

    public function test_union_page_lists_only_its_verified_madrasahs(): void
    {
        $union = Union::with('upazila.district')->firstOrFail();
        $this->madrasahInUnion($union, 'ইউনিয়ন টেস্ট মাদ্রাসা');
        $this->madrasahInUnion($union, 'অপ্রকাশিত মাদ্রাসা', false);

        $this->get('/union/'.$union->slug)
            ->assertOk()
            ->assertSee('ইউনিয়ন টেস্ট মাদ্রাসা')
            ->assertDontSee('অপ্রকাশিত মাদ্রাসা')
            ->assertSee($union->madrasahsLabel());
    }

    public function test_upazila_page_links_to_union_pages(): void
    {
        $union = Union::with('upazila')->firstOrFail();

        $this->get('/upazila/'.$union->upazila->slug)
            ->assertOk()
            ->assertSee('/union/'.$union->slug, false);
    }

    public function test_listing_union_filter_applies_within_selected_upazila(): void
    {
        $union = Union::with('upazila.district')->firstOrFail();
        $this->madrasahInUnion($union, 'ফিল্টার টেস্ট মাদ্রাসা');

        $this->get('/madrasahs?district='.$union->upazila->district->slug
            .'&upazila='.$union->upazila->slug.'&union='.$union->slug)
            ->assertOk()->assertSee('ফিল্টার টেস্ট মাদ্রাসা');
    }

    public function test_sitemap_includes_only_unions_with_verified_madrasahs(): void
    {
        $union = Union::with('upazila')->firstOrFail();
        $empty = Union::where('id', '!=', $union->id)->firstOrFail();
        $this->madrasahInUnion($union, 'সাইটম্যাপ টেস্ট মাদ্রাসা');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/union/'.$union->slug, false)
            ->assertDontSee('/union/'.$empty->slug, false);
    }
}
