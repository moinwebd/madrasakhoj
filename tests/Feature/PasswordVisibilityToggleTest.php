<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Password show/hide (eye) toggle — Moin, 10 Dec 2026: every
 * password field on the site must have one.
 *
 * Each password input is wrapped in a `relative` div with a toggle
 * button (partials/password-toggle) next to it. The button is
 * type="button", carries aria-label + aria-pressed, and swaps the
 * input type password <-> text via the bundled resources/js/app.js
 * handler (no inline scripts — the CSP blocks them).
 */
class PasswordVisibilityToggleTest extends TestCase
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

    protected function toggleCount(string $html): int
    {
        return substr_count($html, 'data-password-toggle');
    }

    /** One toggle per password input: eye + eye-off icons, Bengali
     *  aria-label, aria-pressed=false, type="button". */
    protected function assertToggles(string $html, int $expected): void
    {
        $this->assertSame($expected, $this->toggleCount($html), "Expected {$expected} password toggle(s)");
        $this->assertStringContainsString('data-password-icon-show', $html, 'Eye icon must be present');
        $this->assertStringContainsString('data-password-icon-hide', $html, 'Eye-off icon must be present');
        $this->assertStringContainsString('aria-label="পাসওয়ার্ড দেখান"', $html);
        $this->assertStringContainsString('aria-pressed="false"', $html);
        $this->assertStringContainsString('data-show-label="পাসওয়ার্ড দেখান"', $html);
        $this->assertStringContainsString('data-hide-label="পাসওয়ার্ড লুকান"', $html);
        $this->assertSame($expected, substr_count($html, 'type="button" data-password-toggle'));
        $this->assertSame($expected, substr_count($html, 'class="field pr-11"'));
    }

    public function test_login_page_has_password_toggle(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $this->assertToggles($html, 1);
    }

    public function test_register_page_has_password_toggles(): void
    {
        $html = $this->get(route('rep.register'))->assertOk()->getContent();

        $this->assertToggles($html, 2);
    }

    public function test_reset_password_page_has_password_toggles(): void
    {
        $rep = User::factory()->create(['is_admin' => false]);
        $token = Password::createToken($rep);

        $html = $this->get(route('password.reset', ['token' => $token, 'email' => $rep->email]))
            ->assertOk()->getContent();

        $this->assertToggles($html, 2);
    }

    public function test_admin_login_page_has_password_toggle(): void
    {
        $html = $this->get($this->adminUrl())->assertOk()->getContent();

        $this->assertToggles($html, 1);
    }

    public function test_admin_profile_page_has_password_toggles(): void
    {
        $html = $this->actingAs($this->admin())
            ->get(route('admin.profile.edit'))
            ->assertOk()->getContent();

        $this->assertToggles($html, 3);
    }

    public function test_rep_password_change_page_has_password_toggles(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $html = $this->actingAs($rep)
            ->get(route('rep.account.password'))
            ->assertOk()->getContent();

        $this->assertToggles($html, 3);
    }

    public function test_admin_verification_show_page_has_password_toggles(): void
    {
        $madrasah = $this->makeMadrasah();

        $html = $this->actingAs($this->admin())
            ->get(route('admin.madrasahs.show', $madrasah))
            ->assertOk()->getContent();

        $this->assertToggles($html, 2);
    }
}
