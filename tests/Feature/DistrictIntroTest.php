<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\Madrasah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistrictIntroTest extends TestCase
{
    use RefreshDatabase;

    public function test_district_page_shows_real_counts_and_links(): void
    {
        $division = Division::create(['name_en' => 'Barishal', 'name_bn' => 'বরিশাল', 'slug' => 'barishal']);
        $district = District::create(['division_id' => $division->id, 'name_en' => 'Barishal', 'name_bn' => 'বরিশাল', 'slug' => 'barishal']);
        $base = ['district_id' => $district->id, 'division_id' => $division->id, 'verified' => true];
        Madrasah::create($base + ['name' => 'Girls One', 'name_bn' => 'মহিলা মাদ্রাসা এক', 'slug' => 'girls-one', 'type' => 'qawmi', 'gender' => 'girls', 'board' => 'বেফাকুল মাদারিসিল আরাবিয়া বাংলাদেশ', 'admission_open' => true]);
        Madrasah::create($base + ['name' => 'Boys One', 'name_bn' => 'ছাত্র মাদ্রাসা এক', 'slug' => 'boys-one', 'type' => 'alia', 'gender' => 'boys', 'board' => 'বাংলাদেশ মাদ্রাসা শিক্ষা বোর্ড']);
        // Unverified rows must not be counted.
        Madrasah::create(['district_id' => $district->id, 'division_id' => $division->id, 'verified' => false, 'name' => 'Hidden', 'name_bn' => 'লুকানো মাদ্রাসা', 'slug' => 'hidden-one', 'type' => 'qawmi', 'gender' => 'girls']);

        $this->get('/jela/barishal')->assertOk()
            ->assertSee('যাচাই করা মাদ্রাসা আছে ২টি')
            ->assertSee('মহিলা (ছাত্রী) মাদ্রাসা ১টি')
            ->assertSee('১টিতে এখন ভর্তি চলছে')
            ->assertSee('/mohila-madrasa/barishal', false)
            ->assertSee('/board/befaq', false)
            ->assertSee('district=barishal', false)
            ->assertDontSee('লুকানো মাদ্রাসা');
    }

    public function test_empty_district_page_still_renders(): void
    {
        $division = Division::create(['name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        District::create(['division_id' => $division->id, 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);

        $this->get('/jela/dhaka')->assertOk()->assertSee('এখনো যাচাই করে যোগ করা হয়নি');
    }
}
