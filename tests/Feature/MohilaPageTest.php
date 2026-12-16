<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\Madrasah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MohilaPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_mohila_pages_list_only_girls_madrasahs(): void
    {
        $division = Division::create(['name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        $district = District::create(['division_id' => $division->id, 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        $base = ['type' => 'qawmi', 'district_id' => $district->id, 'division_id' => $division->id, 'verified' => true];
        Madrasah::create($base + ['name' => 'Girls One', 'name_bn' => 'মহিলা মাদ্রাসা এক', 'slug' => 'girls-one', 'gender' => 'girls']);
        Madrasah::create($base + ['name' => 'Boys One', 'name_bn' => 'ছাত্র মাদ্রাসা এক', 'slug' => 'boys-one', 'gender' => 'boys']);

        $this->get('/mohila-madrasa')->assertOk()->assertSee('মহিলা মাদ্রাসা এক')->assertDontSee('ছাত্র মাদ্রাসা এক');
        $this->get('/mohila-madrasa/dhaka')->assertOk()->assertSee('মহিলা মাদ্রাসা এক');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/mohila-madrasa/dhaka', false);
    }
}
