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
 * Role-aware login (Moin, 10 Dec 2026). The public /login is the
 * entry point for BOTH admins and madrasah representatives:
 * admins land on the admin panel, reps on /protinihi, and nobody
 * is bounced to a 404 after a successful login.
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

    public function test_admin_login_lands_on_the_admin_dashboard(): void
    {
        $this->loginAs('admin@madrasakhoj.com', 'admin1234')
            ->assertRedirect($this->adminUrl());

        $this->get($this->adminUrl())->assertOk()->assertSee('অ্যাডমিন ড্যাশবোর্ড');
    }

    public function test_admin_login_returns_to_the_intended_admin_url(): void
    {
        $this->withSession(['url.intended' => $this->adminUrl('/madrasahs')])
            ->loginAs('admin@madrasakhoj.com', 'admin1234')
            ->assertRedirect($this->adminUrl('/madrasahs'));
    }

    public function test_rep_login_lands_on_the_rep_dashboard(): void
    {
        $rep = $this->makeRep($this->makeMadrasah());

        $this->loginAs($rep->email)->assertRedirect('/protinihi');

        $this->get('/protinihi')->assertOk()->assertSee('প্রতিনিধি ড্যাশবোর্ড');
    }

    public function test_rep_login_never_lands_on_an_admin_url(): void
    {
        $rep = $this->makeRep($this->makeMadrasah());

        // Even when the rep originally asked for an admin URL, the
        // login must send them to their own dashboard, never admin.
        $this->withSession(['url.intended' => $this->adminUrl()])
            ->loginAs($rep->email)
            ->assertRedirect('/protinihi');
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

    public function test_guest_admin_url_redirects_to_login_then_admin_lands_on_dashboard(): void
    {
        // Full flow (Problem 2): guest opens the slug URL → /login →
        // logs in as admin → admin dashboard, no 404 anywhere.
        $this->get($this->adminUrl())->assertRedirect('/login');

        $this->loginAs('admin@madrasakhoj.com', 'admin1234')
            ->assertRedirect($this->adminUrl());

        $this->get($this->adminUrl())->assertOk();
    }

    public function test_rep_gets_404_on_the_admin_url(): void
    {
        $rep = $this->makeRep($this->makeMadrasah());

        $this->actingAs($rep)->get($this->adminUrl())->assertNotFound();
    }
}
