<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Representative profile pages redesign (11 Dec 2026): the profile
 * view, the grouped edit form and the logo/cover upload page were
 * restyled (card-flat sections, group titles, always-rendered
 * upload previews, consistent buttons). Functionality, fields and
 * the approval flow are unchanged — these tests pin the rendering
 * and the key elements.
 */
class RepProfileRedesignTest extends TestCase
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
            'email' => 'alpha@example.com',
            'website' => 'https://alpha.example.com',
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

    public function test_profile_view_renders_with_header_details_and_actions(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)
            ->get(route('rep.madrasah.show', $madrasah))
            ->assertOk()
            // Bengali UI (default locale) shows the Bengali display name.
            ->assertSee($madrasah->displayName())
            ->assertSee('01711111111')
            ->assertSee(__('ui.common.verified'))
            ->assertSee(route('rep.update-requests.create', $madrasah))
            ->assertSee(route('rep.madrasah.branding', $madrasah));
    }

    public function test_edit_form_renders_grouped_with_approval_explanation(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)
            ->get(route('rep.update-requests.create', $madrasah))
            ->assertOk()
            ->assertSee(__('ui.rep.group_basic'))
            ->assertSee(__('ui.rep.group_contact'))
            ->assertSee(__('ui.rep.group_education'))
            ->assertSee(__('ui.rep.submit_request'))
            // The intro explains the request goes to the admin first.
            ->assertSee(__('ui.rep.update_request_intro', ['name' => $madrasah->displayName()]));
    }

    public function test_branding_page_renders_previews_upload_boxes_and_limits(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)
            ->get(route('rep.madrasah.branding', $madrasah))
            ->assertOk()
            ->assertSee(__('ui.rep.logo_heading'))
            ->assertSee(__('ui.rep.cover_heading'))
            // Clean empty placeholders when no images exist yet.
            ->assertSee(__('ui.rep.no_logo'))
            ->assertSee(__('ui.rep.no_cover'))
            // 200 KB cap + direct application, no admin approval.
            ->assertSee(__('ui.rep.logo_hint'))
            ->assertSee(__('ui.rep.cover_hint'))
            // Client-side preview hooks for the file inputs.
            ->assertSee('data-preview-for="logo"', false)
            ->assertSee('data-preview-for="cover"', false)
            ->assertSee('data-preview-img="logo"', false)
            ->assertSee('data-preview-img="cover"', false);
    }
}
