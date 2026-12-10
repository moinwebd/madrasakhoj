<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Fortify\Features;
use Tests\TestCase;

/**
 * Admin URL security: the panel lives at a random ADMIN_PATH slug,
 * never at /admin. The hidden URL is a layer only — auth + admin
 * middleware, login throttling and roles are the real security.
 */
class AdminSecurityTest extends TestCase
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

    public function test_admin_path_is_random_and_not_the_default(): void
    {
        $path = config('admin.path');

        $this->assertNotSame('admin', $path);
        $this->assertGreaterThanOrEqual(24, strlen($path));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]+$/', $path);
    }

    public function test_old_admin_url_returns_404_for_everyone(): void
    {
        $this->get('/admin')->assertNotFound();

        $plain = User::factory()->create(['is_admin' => false]);
        $this->actingAs($plain)->get('/admin')->assertNotFound();

        $this->actingAs($this->admin())->get('/admin')->assertNotFound();
    }

    public function test_guests_are_redirected_to_the_admin_login_page_from_admin_urls(): void
    {
        // The admin slug root IS the admin login page (200, login
        // form). Guests on any OTHER admin route are sent there
        // (intended URL saved), never to the public /login.
        $this->get($this->adminUrl())->assertOk()->assertSee('অ্যাডমিন লগইন');
        $this->get($this->adminUrl('/madrasahs'))->assertRedirect($this->adminUrl());
        $this->get($this->adminUrl('/dashboard'))->assertRedirect($this->adminUrl());
    }

    public function test_non_admins_get_404_on_the_real_admin_url(): void
    {
        // Logged-in users who are not admins still get a 404, so the
        // panel stays hidden from representatives and plain users.
        $plain = User::factory()->create(['is_admin' => false]);
        $this->actingAs($plain)->get($this->adminUrl())->assertNotFound();
        $this->actingAs($plain)->get($this->adminUrl('/backup'))->assertNotFound();
    }

    public function test_admin_login_redirects_to_the_dashboard(): void
    {
        // The admin logs in at the slug root, NOT at the public
        // /login (which rejects admin accounts).
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->from('/login')
            ->post('/login', ['email' => 'admin@madrasakhoj.com', 'password' => 'admin1234'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), ['email' => 'admin@madrasakhoj.com', 'password' => 'admin1234'])
            ->assertRedirect($this->adminUrl('/dashboard'));

        $this->get($this->adminUrl('/dashboard'))->assertOk()->assertSee('অ্যাডমিন ড্যাশবোর্ড');
    }

    public function test_admin_url_is_not_in_sitemap(): void
    {
        $this->get('/sitemap.xml')->assertOk()
            ->assertDontSee(config('admin.path'));
    }

    public function test_registration_routes_are_unavailable(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'X', 'email' => 'x@example.com', 'password' => 'secret123',
        ])->assertNotFound();
    }

    public function test_seeded_admin_is_super_admin_and_new_admins_are_plain_admin(): void
    {
        $this->assertSame('super_admin', $this->admin()->role);
        $this->assertTrue($this->admin()->isSuperAdmin());

        $plain = User::factory()->create(['is_admin' => true]);
        // fresh(): the DB default ('admin') is not in the in-memory
        // model until it is re-read from the database.
        $this->assertSame('admin', $plain->fresh()->role);
        $this->assertFalse($plain->isSuperAdmin());
    }

    public function test_backup_restore_is_super_admin_only(): void
    {
        $plain = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($plain)
            ->post(route('admin.backups.restore'), [
                'backup' => UploadedFile::fake()->create('backup.sql', 10, 'application/sql'),
                'confirm' => '1',
            ])->assertNotFound();

        // The super admin passes the gate (the restore itself fails on
        // the test database and redirects back with an error — that is
        // the gate passing, not a 404).
        $this->actingAs($this->admin())
            ->post(route('admin.backups.restore'), [
                'backup' => UploadedFile::fake()->create('backup.sql', 10, 'application/sql'),
                'confirm' => '1',
            ])->assertRedirect();

        // Clean up the uploaded file: it lives in the REAL backup
        // directory, and a leftover upload-*.sql would confuse other
        // tests that pick the newest dump from that directory.
        array_map('unlink', glob(\App\Support\Backup::directory().'/upload-*.sql') ?: []);
    }

    public function test_admin_login_attempts_are_logged(): void
    {
        // Failed attempt FIRST: after a successful login the client is
        // authenticated, so a second POST to the admin login never
        // attempts auth (guest middleware redirects) and no Failed
        // event fires.
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), ['email' => 'admin@madrasakhoj.com', 'password' => 'wrong-password']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login_failed']);

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), ['email' => 'admin@madrasakhoj.com', 'password' => 'admin1234'])
            ->assertRedirect($this->adminUrl('/dashboard'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login']);
    }

    public function test_two_factor_is_removed(): void
    {
        // Moin's decision (10 Dec 2026): no 2FA. The columns must not
        // exist and the Fortify feature must stay off; roles stay.
        $this->assertTrue(Schema::hasColumn('users', 'role'));
        $this->assertFalse(Schema::hasColumn('users', 'two_factor_secret'));
        $this->assertFalse(Schema::hasColumn('users', 'two_factor_recovery_codes'));
        $this->assertFalse(Schema::hasColumn('users', 'two_factor_confirmed_at'));
        $this->assertFalse(Features::enabled(Features::twoFactorAuthentication()));
    }

    public function test_repeated_failed_logins_are_throttled(): void
    {
        // A dedicated admin account, so the throttle key (email+IP)
        // cannot leak into other tests that log in as the main admin.
        User::factory()->create([
            'email' => 'throttle-admin@example.com',
            'is_admin' => true,
            'password' => Hash::make('correct-password'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->withoutMiddleware(VerifyCsrfToken::class)
                ->post($this->adminUrl('/login'), ['email' => 'throttle-admin@example.com', 'password' => 'wrong-password'])
                ->assertSessionHasErrors('email');
        }

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), ['email' => 'throttle-admin@example.com', 'password' => 'wrong-password'])
            ->assertStatus(429);
    }
}
