<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\User;
use App\Support\CsvImport;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Elhaqi number + board (Moin, 13 Dec 2026): the Qawmi
 * counterpart of EIIN — admin CRUD, public profile display,
 * CSV import/export.
 */
class ElhaqiFieldTest extends TestCase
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

    protected function makeMadrasah(array $overrides = []): Madrasah
    {
        $district = District::where('slug', 'gopalganj')->firstOrFail();

        return Madrasah::create(array_merge([
            'name' => 'Jamia Islamia Darul Ulum Khademul Islam Gawhardanga',
            'name_bn' => 'জামিআ’ ইসলামিয়া দারুল উলূম খাদেমুল ইসলাম গওহরডাঙ্গা',
            'slug' => 'gawhardanga-test',
            'type' => 'qawmi',
            'district_id' => $district->id,
            'division_id' => $district->division_id,
            'verified' => true,
        ], $overrides));
    }

    public function test_admin_can_save_elhaqi_number_and_board(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->actingAs($this->admin())
            ->put(route('admin.madrasahs.update', $madrasah), [
                'name' => $madrasah->name,
                'name_bn' => $madrasah->name_bn,
                'slug' => $madrasah->slug,
                'type' => 'qawmi',
                'district_id' => $madrasah->district_id,
                'elhaqi_number' => '1',
                'board' => 'গওহরডাঙ্গা বোর্ড',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('1', $madrasah->fresh()->elhaqi_number);
        $this->assertSame('গওহরডাঙ্গা বোর্ড', $madrasah->fresh()->board);
    }

    public function test_profile_displays_elhaqi_number_and_board(): void
    {
        $madrasah = $this->makeMadrasah([
            'elhaqi_number' => '84',
            'board' => 'গওহরডাঙ্গা বোর্ড',
        ]);

        $this->get(route('madrasahs.show', $madrasah->slug))
            ->assertOk()
            ->assertSee('এলহাকি নম্বর')
            ->assertSee('84')
            ->assertSee('গওহরডাঙ্গা বোর্ড');
    }

    public function test_csv_import_accepts_elhaqi_number_and_board(): void
    {
        $csv = "name_bn,type,district,elhaqi_number,board\n"
            ."মাউলী মাদরাসা,qawmi,নড়াইল,204,গওহরডাঙ্গা বোর্ড\n";
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, $csv);

        $result = CsvImport::parse($path);
        unlink($path);
        $validated = CsvImport::validateRow($result['rows'][0]);

        $this->assertSame([], $validated['errors']);
        $this->assertSame('204', $validated['data']['elhaqi_number']);
        $this->assertSame('গওহরডাঙ্গা বোর্ড', $validated['data']['board']);
    }
}
