<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\Madrasah;
use App\Models\Upazila;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatedMadrasahsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_shows_related_from_same_upazila_only(): void
    {
        $division = Division::create(['name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        $district = District::create(['division_id' => $division->id, 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        $upazila = Upazila::create(['district_id' => $district->id, 'name_en' => 'Savar', 'name_bn' => 'সাভার', 'slug' => 'savar']);
        $other = Upazila::create(['district_id' => $district->id, 'name_en' => 'Dhamrai', 'name_bn' => 'ধামরাই', 'slug' => 'dhamrai']);
        $base = ['district_id' => $district->id, 'division_id' => $division->id, 'verified' => true, 'type' => 'qawmi', 'gender' => 'boys'];

        Madrasah::create($base + ['upazila_id' => $upazila->id, 'name' => 'Main', 'name_bn' => 'মূল মাদ্রাসা', 'slug' => 'main-one']);
        Madrasah::create($base + ['upazila_id' => $upazila->id, 'name' => 'Neighbour', 'name_bn' => 'পাশের মাদ্রাসা', 'slug' => 'neighbour-one']);
        Madrasah::create($base + ['upazila_id' => $other->id, 'name' => 'Far', 'name_bn' => 'দূরের মাদ্রাসা', 'slug' => 'far-one']);
        Madrasah::create(array_merge($base, ['verified' => false]) + ['upazila_id' => $upazila->id, 'name' => 'Hidden', 'name_bn' => 'লুকানো মাদ্রাসা', 'slug' => 'hidden-one']);

        $this->get('/madrasahs/main-one')->assertOk()
            ->assertSee('একই এলাকার আরো মাদ্রাসা')
            ->assertSee('পাশের মাদ্রাসা')
            ->assertDontSee('দূরের মাদ্রাসা')
            ->assertDontSee('লুকানো মাদ্রাসা');
    }

    public function test_profile_without_neighbours_has_no_related_section(): void
    {
        $division = Division::create(['name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        $district = District::create(['division_id' => $division->id, 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        Madrasah::create(['district_id' => $district->id, 'division_id' => $division->id, 'verified' => true,
            'type' => 'qawmi', 'gender' => 'boys', 'name' => 'Alone', 'name_bn' => 'একা মাদ্রাসা', 'slug' => 'alone-one']);

        $this->get('/madrasahs/alone-one')->assertOk()->assertDontSee('একই এলাকার আরো মাদ্রাসা');
    }
}
