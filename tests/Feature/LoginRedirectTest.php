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
 * Role-aware login (Moin, 10 Dec 2026, revised). Two separate login
 * pages: the public /login is for madrasah representatives ONLY
 * (admins are rejected there with a generic message and no session),
 * and the admin slug root is the dedicated admin login page
 * (AdminAuthController). Reps land on /protinidhi; admins land on
 * the admin dashboard; nobody is bounced to a 404 after a
 * successful login.
 */
class LoginRedirectTest extends TestCase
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

    protected function district(): District
    {
        return District::where('slug', 'mymensingh')->firstOrFail();
    }

    protected function makeMadrasah(): Madrasah
    {
        return Madrasah::create([
            'name' => 'Test Madrasah Login',
            'name_bn' => 'টেস্ট মাদ্রাসা লগইন',
            'slug' => 'test-madrasah-login-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
        ]);
    }

    protected function makeRep(Madrasah $madrasah): User
    {
        $user = User::factory()->create([
            'email' => 'rep-login-'.$madrasah->id.'@example.com',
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

    protected function loginAs(string $email, string $password = 'password'): \Illuminate\Testing\TestResponse
    {
        return $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/login', ['email' => $email, 'password' => $password]);
    }

    protected function adminLoginAs(string $email, string $password = 'admin1234'): \Illuminate\Testing\TestResponse
    {
        return $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), ['email' => $email, 'password' => $password]);
    }

    public function test_admin_login_via_public_login_is_rejected(): void
    {
        // Admins must use their own login page: /login rejects them
        // with a generic message, creates no session, and never
        // reveals the admin URL/slug.
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->from('/login')
            ->post('/login', ['email' => 'admin@madrasakhoj.com', 'password' => 'admin1234'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_login_at_slug_root_lands_on_the_admin_dashboard(): void
    {
        $this->adminLoginAs('admin@madrasakhoj.com')
            ->assertRedirect($this->adminUrl('/dashboard'));

        $this->get($this->adminUrl('/dashboard'))->assertOk()->assertSee('অ্যাডমিন ড্যাশবোর্ড');
    }

    public function test_admin_login_returns_to_the_intended_admin_url(): void
    {
        $this->withSession(['url.intended' => $this->adminUrl('/madrasahs')])
            ->adminLoginAs('admin@madrasakhoj.com')
            ->assertRedirect($this->adminUrl('/madrasahs'));
    }

    public function test_guest_on_slug_root_sees_the_admin_login_page(): void
    {
        // The slug root IS the admin login page now (200, login form)
        // — it no longer redirects guests to /login.
        $this->get($this->adminUrl())->assertOk()->assertSee('অ্যাডমিন লগইন');
    }

    public function test_guest_on_other_admin_routes_is_redirected_to_the_admin_login_page(): void
    {
        $this->get($this->adminUrl('/madrasahs'))->assertRedirect($this->adminUrl());
        $this->get($this->adminUrl('/dashboard'))->assertRedirect($this->adminUrl());
    }

    public function test_logged_in_admin_on_slug_root_is_redirected_to_the_dashboard(): void
    {
        $this->actingAs($this->admin())->get($this->adminUrl())
            ->assertRedirect($this->adminUrl('/dashboard'));
    }

    public function test_rep_login_lands_on_the_rep_dashboard(): void
    {
        $rep = $this->makeRep($this->makeMadrasah());

        $this->loginAs($rep->email)->assertRedirect('/protinidhi');

        $this->get('/protinidhi')->assertOk()->assertSee('প্রতিনিধি ড্যাশবোর্ড');
    }

    public function test_rep_login_never_lands_on_an_admin_url(): void
    {
        $rep = $this->makeRep($this->makeMadrasah());

        // Even when the rep originally asked for an admin URL, the
        // login must send them to their own dashboard, never admin.
        $this->withSession(['url.intended' => $this->adminUrl('/dashboard')])
            ->loginAs($rep->email)
            ->assertRedirect('/protinidhi');
    }

    public function test_plain_user_login_lands_on_the_homepage(): void
    {
        $plain = User::factory()->create([
            'email' => 'plain-login@example.com',
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);

        $this->loginAs($plain->email)->assertRedirect('/');
    }

    public function test_rep_gets_404_on_admin_urls(): void
    {
        $rep = $this->makeRep($this->makeMadrasah());

        $this->actingAs($rep)->get($this->adminUrl())->assertNotFound();
        $this->actingAs($rep)->get($this->adminUrl('/dashboard'))->assertNotFound();
        $this->actingAs($rep)->get($this->adminUrl('/madrasahs'))->assertNotFound();
    }
}
