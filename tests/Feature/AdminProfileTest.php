<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Admin Profile & Account Settings (Moin's spec §3): one page for
 * name/email/password, linked from both User Management → Admin
 * Profile and Settings → Account Settings. Saving never logs the
 * admin out. The Security page shows real login attempts only.
 */
class AdminProfileTest extends TestCase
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

    public function test_guest_is_redirected_to_the_admin_login_page(): void
    {
        $this->get(route('admin.profile.edit'))->assertRedirect($this->adminUrl());
    }

    public function test_admin_profile_page_loads(): void
    {
        $this->actingAs($this->admin())->get(route('admin.profile.edit'))
            ->assertOk()->assertSee('অ্যাডমিন প্রোফাইল')->assertSee('admin@madrasakhoj.com');
    }

    public function test_editing_name_keeps_the_admin_logged_in(): void
    {
        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->put(route('admin.profile.update'), ['name' => 'New Admin Name', 'email' => 'admin@madrasakhoj.com'])
            ->assertRedirect(route('admin.profile.edit'));

        $this->assertSame('New Admin Name', $this->admin()->fresh()->name);

        // Still logged in: the dashboard still opens.
        $this->get($this->adminUrl('/dashboard'))->assertOk();
    }

    public function test_changing_email_requires_a_unique_address(): void
    {
        $adminId = $this->admin()->id;
        $other = User::factory()->create(['email' => 'other@example.com']);

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->put(route('admin.profile.update'), ['name' => 'Admin', 'email' => $other->email])
            ->assertSessionHasErrors('email');

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->put(route('admin.profile.update'), ['name' => 'Admin', 'email' => 'new-admin@example.com'])
            ->assertRedirect(route('admin.profile.edit'));
        // Look the admin up by id: the email itself just changed.
        $this->assertSame('new-admin@example.com', User::findOrFail($adminId)->email);
    }

    public function test_wrong_current_password_does_not_change_the_password(): void
    {
        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin',
                'email' => 'admin@madrasakhoj.com',
                'current_password' => 'wrong-password',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('admin1234', $this->admin()->fresh()->password));
    }

    public function test_correct_current_password_changes_the_password_and_keeps_the_session(): void
    {
        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin',
                'email' => 'admin@madrasakhoj.com',
                'current_password' => 'admin1234',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])->assertRedirect(route('admin.profile.edit'));

        $this->assertTrue(Hash::check('NewPass123', $this->admin()->fresh()->password));

        // Still logged in, and the new password works at the admin login.
        $this->get($this->adminUrl('/dashboard'))->assertOk();
        $this->withoutMiddleware(VerifyCsrfToken::class)->post('/logout');
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), ['email' => 'admin@madrasakhoj.com', 'password' => 'NewPass123'])
            ->assertRedirect($this->adminUrl('/dashboard'));
    }

    public function test_security_page_shows_real_login_attempts(): void
    {
        // One failed + one successful attempt, then the page must
        // show both (real data from activity_logs, no fake stats).
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), ['email' => 'admin@madrasakhoj.com', 'password' => 'wrong-password']);
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), ['email' => 'admin@madrasakhoj.com', 'password' => 'admin1234']);

        $this->get(route('admin.security.index'))
            ->assertOk()
            ->assertSee('নিরাপত্তা')
            ->assertSee('admin@madrasakhoj.com')
            ->assertSee('সফল')
            ->assertSee('ব্যর্থ');
    }
}
