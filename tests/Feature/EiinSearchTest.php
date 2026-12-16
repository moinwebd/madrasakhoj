<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\Madrasah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EiinSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_madrasah_by_eiin_elhaqi_and_markaz_code(): void
    {
        $division = Division::create(['name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        $district = District::create(['division_id' => $division->id, 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        $base = ['type' => 'alia', 'district_id' => $district->id, 'division_id' => $division->id, 'verified' => true];
        Madrasah::create($base + ['name' => 'Alia One', 'name_bn' => 'আলিয়া এক', 'slug' => 'alia-one', 'eiin' => '107856']);
        Madrasah::create($base + ['name' => 'Qawmi Two', 'name_bn' => 'কওমী দুই', 'slug' => 'qawmi-two', 'type' => 'qawmi', 'elhaqi_number' => '4521', 'data_notes' => 'বেফাক মারকায কোড: M000123']);

        $this->get('/madrasahs?q=107856')->assertOk()->assertSee('আলিয়া এক')->assertDontSee('কওমী দুই');
        $this->get('/madrasahs?q=১০৭৮৫৬')->assertOk()->assertSee('আলিয়া এক');
        $this->get('/madrasahs?q=4521')->assertOk()->assertSee('কওমী দুই')->assertDontSee('আলিয়া এক');
        $this->get('/madrasahs?q=M000123')->assertOk()->assertSee('কওমী দুই');
    }
}
