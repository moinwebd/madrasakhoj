<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\MadrasahUpdateRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Madrasah NAME change (Moin, 11 Dec 2026): the approval-based
 * rep name edit was NOT built. The name stays admin-only for
 * representatives; instead, wherever a name is FIRST entered the
 * form says the name can be changed later through the admin.
 */
class RepNameAdminNoteTest extends TestCase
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

    protected function district(string $slug = 'mymensingh'): District
    {
        return District::where('slug', $slug)->firstOrFail();
    }

    protected function makeMadrasah(array $overrides = []): Madrasah
    {
        return Madrasah::create(array_merge([
            'name' => 'Test Madrasah Alpha',
            'name_bn' => 'টেস্ট মাদ্রাসা আলফা',
            'slug' => 'test-madrasah-alpha-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
            'phone' => '01711111111',
        ], $overrides));
    }

    protected function makeRep(Madrasah $madrasah): User
    {
        $user = User::factory()->create([
            'email' => 'rep-'.$madrasah->id.'@example.com',
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);
        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $this->admin()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }

    public function test_registration_form_shows_name_admin_note(): void
    {
        $this->get(route('rep.register'))
            ->assertOk()
            ->assertSee(__('ui.submit.name_admin_note'));
    }

    public function test_submission_form_shows_name_admin_note(): void
    {
        $this->get(route('submissions.create'))
            ->assertOk()
            ->assertSee(__('ui.submit.name_admin_note'));
    }

    public function test_rep_edit_form_has_no_name_field(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)
            ->get(route('rep.update-requests.create', $madrasah))
            ->assertOk()
            ->assertDontSee('name="name"', false)
            ->assertDontSee(__('ui.submit.name_admin_note'));
    }

    public function test_rep_cannot_propose_a_name_change(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.update-requests.store', $madrasah), [
            'phone' => '01822222222',
            'name' => 'Changed Name',
        ])->assertRedirect();

        $this->assertSame(
            ['phone' => '01822222222'],
            MadrasahUpdateRequest::first()->changes
        );
        $this->assertSame('Test Madrasah Alpha', $madrasah->fresh()->name);
    }
}
