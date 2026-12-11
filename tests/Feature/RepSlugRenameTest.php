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
 * Representative portal slug rename (Moin, 11 Dec 2026):
 * /protinihi → /protinidhi. Route NAMES are unchanged; only the
 * URL segment moved. Old bookmarks keep working via 301 redirects.
 */
class RepSlugRenameTest extends TestCase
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

    protected function makeRep(Madrasah $madrasah, ?User $user = null): User
    {
        $user ??= User::factory()->create([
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

    public function test_new_rep_portal_routes_work_for_an_approved_rep(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->assertSame('/protinidhi', parse_url(route('rep.dashboard'), PHP_URL_PATH));
        $this->assertSame('/protinidhi/apekkha', parse_url(route('rep.pending'), PHP_URL_PATH));

        $this->actingAs($rep)->get('/protinidhi')->assertOk();
        $this->actingAs($rep)->get('/protinidhi/madrasahs/'.$madrasah->id.'/branding')->assertOk();
        $this->actingAs($rep)->get('/protinidhi/madrasahs/'.$madrasah->id.'/halnagad')->assertOk();
    }

    public function test_old_bare_slug_redirects_301_to_the_new_slug(): void
    {
        $this->get('/protinihi')->assertStatus(301)->assertRedirect('/protinidhi');
    }

    public function test_old_pending_slug_redirects_301_to_the_new_pending_page(): void
    {
        $this->get('/protinihi/apekkha')->assertStatus(301)->assertRedirect('/protinidhi/apekkha');
    }

    public function test_old_nested_slug_redirects_301_preserving_the_remainder(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->get('/protinihi/madrasahs/'.$madrasah->id.'/branding')
            ->assertStatus(301)
            ->assertRedirect('/protinidhi/madrasahs/'.$madrasah->id.'/branding');
    }
}
