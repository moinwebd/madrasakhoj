<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Dedicated Super Admin login at the admin slug root (Moin's spec
 * §2). The slug root shows ONLY the admin login page; the login
 * POST lives under the admin path (not Fortify's /login); reps are
 * rejected there; and reps can never open any admin route.
 */
class AdminAuthTest extends TestCase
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

    protected function adminLogin(string $email, string $password): \Illuminate\Testing\TestResponse
    {
        return $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), ['email' => $email, 'password' => $password]);
    }

    protected function makeRep(): User
    {
        $district = District::where('slug', 'mymensingh')->firstOrFail();
        $madrasah = Madrasah::create([
            'name' => 'Test Madrasah Auth',
            'name_bn' => 'টেস্ট মাদ্রাসা অথ',
            'slug' => 'test-madrasah-auth-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $district->id,
            'division_id' => $district->division_id,
            'verified' => true,
        ]);
        $user = User::factory()->create([
            'email' => 'rep-auth-'.uniqid().'@example.com',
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

    public function test_slug_root_shows_the_admin_login_form(): void
    {
        $this->get($this->adminUrl())->assertOk()
            ->assertSee('অ্যাডমিন লগইন')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_wrong_credentials_are_rejected_with_a_generic_error(): void
    {
        $this->adminLogin('admin@madrasakhoj.com', 'wrong-password')
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Unknown email: same generic error, nothing revealed.
        $this->adminLogin('nobody@example.com', 'wrong-password')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_correct_admin_credentials_land_on_the_dashboard(): void
    {
        $this->adminLogin('admin@madrasakhoj.com', 'admin1234')
            ->assertRedirect($this->adminUrl('/dashboard'));

        $this->get($this->adminUrl('/dashboard'))->assertOk()->assertSee('অ্যাডমিন ড্যাশবোর্ড');
    }

    public function test_rep_account_is_rejected_at_the_admin_login(): void
    {
        $rep = $this->makeRep();

        $this->adminLogin($rep->email, 'password')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_rep_cannot_open_any_admin_route(): void
    {
        $rep = $this->makeRep();
        $adminUrls = [
            $this->adminUrl(),
            $this->adminUrl('/dashboard'),
            $this->adminUrl('/madrasahs'),
            $this->adminUrl('/madrasahs/pending'),
            $this->adminUrl('/madrasahs/approved'),
            $this->adminUrl('/madrasahs/rejected'),
            $this->adminUrl('/madrasahs/claims'),
            $this->adminUrl('/madrasahs/reports'),
            $this->adminUrl('/notices'),
            $this->adminUrl('/chakri'),
            $this->adminUrl('/protinidhi'),
            $this->adminUrl('/profile'),
            $this->adminUrl('/security'),
            $this->adminUrl('/jachai'),
            $this->adminUrl('/duplicates'),
            $this->adminUrl('/karjokolap'),
            $this->adminUrl('/amdani'),
            $this->adminUrl('/link'),
            $this->adminUrl('/backup'),
        ];

        foreach ($adminUrls as $url) {
            // Never 200 for a rep: either a 404 (panel hides itself)
            // or a redirect to the admin login page.
            $status = $this->actingAs($rep)->get($url)->getStatusCode();
            $this->assertContains($status, [302, 404], "Rep got {$status} on {$url}");
        }
    }

    public function test_guest_is_redirected_to_the_admin_login_page_from_admin_routes(): void
    {
        foreach ([$this->adminUrl('/dashboard'), $this->adminUrl('/madrasahs'), $this->adminUrl('/profile')] as $url) {
            $this->get($url)->assertRedirect($this->adminUrl());
        }
    }

    public function test_admin_login_page_is_not_linked_from_public_pages(): void
    {
        // No public page may link to the admin slug.
        $this->get('/')->assertDontSee(config('admin.path'));
        $this->get('/madrasahs')->assertDontSee(config('admin.path'));
        $this->get('/login')->assertDontSee(config('admin.path'));
    }
}
