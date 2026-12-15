<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\Madrasah;
use App\Models\Submission;
use App\Models\User;
use App\Support\SubmissionReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionBoardTest extends TestCase
{
    use RefreshDatabase;

    private function district(): District
    {
        $division = Division::create(['name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);

        return District::create(['division_id' => $division->id, 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
    }

    public function test_joma_form_offers_board_choices_and_stores_the_pick(): void
    {
        $district = $this->district();

        $this->get('/joma')->assertOk()->assertSee('বেফাকুল মাদারিসিল আরাবিয়া বাংলাদেশ');

        $this->post('/joma', [
            'name' => 'Test Madrasah',
            'type' => 'qawmi',
            'district_id' => $district->id,
            'board' => 'বেফাকুল মাদারিসিল আরাবিয়া বাংলাদেশ',
        ])->assertRedirect();

        $this->assertSame(
            'বেফাকুল মাদারিসিল আরাবিয়া বাংলাদেশ',
            Submission::firstOrFail()->board
        );
    }

    public function test_unknown_board_value_is_rejected(): void
    {
        $district = $this->district();

        $this->post('/joma', [
            'name' => 'Test Madrasah',
            'type' => 'qawmi',
            'district_id' => $district->id,
            'board' => 'ভুয়া বোর্ড',
        ])->assertSessionHasErrors('board');

        $this->assertSame(0, Submission::count());
    }

    public function test_approved_submission_copies_board_to_the_madrasah(): void
    {
        $district = $this->district();
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        $submission = Submission::create([
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'name' => 'Board Madrasah',
            'type' => 'qawmi',
            'district_id' => $district->id,
            'board' => 'গওহরডাঙ্গা বোর্ড',
        ]);

        $madrasah = SubmissionReview::approve($submission, $admin);

        $this->assertInstanceOf(Madrasah::class, $madrasah);
        $this->assertSame('গওহরডাঙ্গা বোর্ড', $madrasah->board);
    }
}
