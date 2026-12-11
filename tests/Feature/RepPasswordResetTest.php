<?php

namespace Tests\Feature;

use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Representative forgot-password flow (Moin, 10 Dec 2026).
 *
 * Fortify resetPasswords with the standard email-link flow:
 * /forgot-password requests a link, /reset-password/{token} sets
 * a new password. The answer is IDENTICAL whether the email
 * exists or not (no account enumeration), tokens expire after
 * 60 minutes, reset-link requests are throttled at 5/minute,
 * and the new password uses the same strong rule as registration.
 */
class RepPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function rep(): User
    {
        $user = User::factory()->create([
            'name' => 'Test Representative',
            'email' => 'rep-'.uniqid().'@example.com',
            'is_admin' => false,
            'role' => 'representative',
            'password' => Hash::make('Oldpass123'),
        ]);

        // Approved representative link, so a successful login lands
        // on /protinidhi (see LoginResponse).
        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail()->id,
            'status' => 'approved',
            'approved_by' => User::where('email', 'admin@madrasakhoj.com')->firstOrFail()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }

    protected function requestReset(string $email): \Illuminate\Testing\TestResponse
    {
        return $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/forgot-password', ['email' => $email]);
    }

    public function test_forgot_password_page_loads_and_login_page_links_to_it(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee(__('ui.auth.forgot_heading'), false);

        $this->get('/login')
            ->assertOk()
            ->assertSee(route('password.request'), false);
    }

    public function test_known_email_creates_a_token_and_shows_the_generic_message(): void
    {
        $rep = $this->rep();
        $message = __('ui.auth.reset_link_sent');

        $this->requestReset($rep->email)
            ->assertRedirect()
            ->assertSessionHas('status', $message);

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $rep->email]);
    }

    public function test_unknown_email_shows_the_same_message_and_creates_no_token(): void
    {
        $message = __('ui.auth.reset_link_sent');

        // Identical response to the known-email case — an attacker
        // cannot tell whether the address has an account.
        $this->requestReset('nobody-'.uniqid().'@example.com')
            ->assertRedirect()
            ->assertSessionHas('status', $message)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_reset_with_a_valid_token_changes_the_password_and_allows_login(): void
    {
        $rep = $this->rep();
        $token = Password::createToken($rep);

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/reset-password', [
                'token' => $token,
                'email' => $rep->email,
                'password' => 'Newpass123',
                'password_confirmation' => 'Newpass123',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('Newpass123', $rep->fresh()->password));
        $this->assertFalse(Hash::check('Oldpass123', $rep->fresh()->password));

        // Old password no longer works; new password logs in.
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/login', ['email' => $rep->email, 'password' => 'Oldpass123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/login', ['email' => $rep->email, 'password' => 'Newpass123'])
            ->assertRedirect('/protinidhi');
        $this->assertAuthenticatedAs($rep);
    }

    public function test_reset_with_an_invalid_token_is_rejected(): void
    {
        $rep = $this->rep();
        Password::createToken($rep);

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/reset-password', [
                'token' => 'not-a-real-token',
                'email' => $rep->email,
                'password' => 'Newpass123',
                'password_confirmation' => 'Newpass123',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Oldpass123', $rep->fresh()->password));
    }

    public function test_reset_with_an_expired_token_is_rejected(): void
    {
        $rep = $this->rep();
        $token = Password::createToken($rep);

        // Tokens expire after 60 minutes (config/auth.php) — age
        // this one past expiry.
        DB::table('password_reset_tokens')
            ->where('email', $rep->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/reset-password', [
                'token' => $token,
                'email' => $rep->email,
                'password' => 'Newpass123',
                'password_confirmation' => 'Newpass123',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Oldpass123', $rep->fresh()->password));
    }

    public function test_reset_with_a_weak_password_is_rejected(): void
    {
        $rep = $this->rep();
        $token = Password::createToken($rep);

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/reset-password', [
                'token' => $token,
                'email' => $rep->email,
                'password' => 'short1',
                'password_confirmation' => 'short1',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Oldpass123', $rep->fresh()->password));
    }

    public function test_reset_link_requests_are_throttled(): void
    {
        $rep = $this->rep();

        for ($i = 0; $i < 5; $i++) {
            $this->requestReset($rep->email)->assertRedirect();
        }

        // The 6th request within a minute is refused (429).
        $this->requestReset($rep->email)->assertStatus(429);
    }

    public function test_admin_account_can_also_reset_then_logs_in_at_the_admin_page(): void
    {
        $admin = User::where('email', 'admin@madrasakhoj.com')->firstOrFail();
        $token = Password::createToken($admin);

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/reset-password', [
                'token' => $token,
                'email' => $admin->email,
                'password' => 'AdminNew123',
                'password_confirmation' => 'AdminNew123',
            ])
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('AdminNew123', $admin->fresh()->password));
    }
}
