<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\Madrasah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_board_page_lists_only_that_boards_verified_madrasahs(): void
    {
        $division = Division::create(['name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        $district = District::create(['division_id' => $division->id, 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        $base = ['type' => 'qawmi', 'district_id' => $district->id, 'division_id' => $division->id, 'verified' => true];
        Madrasah::create($base + ['name' => 'Befaq One', 'name_bn' => 'বেফাক মাদ্রাসা', 'slug' => 'befaq-one', 'board' => 'বেফাকুল মাদারিসিল আরাবিয়া বাংলাদেশ']);
        Madrasah::create($base + ['name' => 'Other One', 'name_bn' => 'অন্য মাদ্রাসা', 'slug' => 'other-one', 'board' => 'গওহরডাঙ্গা বোর্ড']);

        $this->get('/board/befaq')->assertOk()
            ->assertSee('বেফাক মাদ্রাসা')
            ->assertSee('গওহরডাঙ্গা বোর্ড');
        $this->get('/board/unknown')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/board/befaq', false);
    }
}
