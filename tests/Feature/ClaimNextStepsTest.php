<?php

namespace Tests\Feature;

use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Tests\TestCase;

/**
 * "এই প্রোফাইলটি আমার" — the claim flow must show the claimant what
 * happens next, because filing a claim alone creates NO account.
 *
 * - The claim form shows the 3 next steps, with a link to register
 *   at /nibondhon (Moin, 10 Dec 2026).
 * - The claim-received flash tells the claimant to register.
 * - Approving a guest claim (no user_id) must NOT claim a
 *   representative was linked — it shows the no-account message and
 *   creates no link. Approving a claim that carries a user_id links
 *   that account and shows the linked message.
 */
class ClaimNextStepsTest extends TestCase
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

    protected function madrasah(): Madrasah
    {
        return Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();
    }

    protected function claimPayload(): array
    {
        return [
            'claimant_name' => 'Test Claimant',
            'claimant_phone' => '01711111111',
            'relation' => 'মুহতামিম',
            'message' => 'আমি এই মাদ্রাসার মুহতামিম।',
        ];
    }

    public function test_claim_form_shows_next_steps_with_register_link(): void
    {
        $html = $this->get(route('claims.create', $this->madrasah()->slug))
            ->assertOk()->getContent();

        $this->assertStringContainsString(__('ui.claim.next_steps_title'), $html);
        $this->assertStringContainsString(__('ui.claim.next_steps_1'), $html);
        $this->assertStringContainsString(__('ui.claim.next_steps_2'), $html);
        $this->assertStringContainsString(__('ui.claim.next_steps_3_link'), $html);
        $this->assertStringContainsString(route('rep.register'), $html, 'Next steps must link to registration');
    }

    public function test_claim_submit_flash_tells_claimant_to_register(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('claims.store', $this->madrasah()->slug), $this->claimPayload())
            ->assertRedirect(route('madrasahs.show', $this->madrasah()->slug))
            // The exact flash string contains the registration next step.
            ->assertSessionHas('success', __('ui.flash.claim_received'));

        $this->assertStringContainsString('নিবন্ধন', __('ui.flash.claim_received'), 'Flash must point to registration as the next step');

        $claim = Submission::where('kind', 'claim')->firstOrFail();
        $this->assertSame('pending', $claim->status);
        $this->assertNull($claim->user_id, 'A guest claim carries no account');
    }

    public function test_admin_approving_guest_claim_shows_no_account_message(): void
    {
        $madrasah = $this->madrasah();
        $claim = Submission::create([
            'kind' => 'claim', 'status' => 'pending', 'madrasah_id' => $madrasah->id,
            'claimant_name' => 'Test', 'claimant_phone' => '01711111111',
            'relation' => 'মুহতামিম', 'message' => 'দাবি করছি।',
        ]);
        $before = $madrasah->toArray();

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.approve', $claim))
            ->assertRedirect()
            ->assertSessionHas('success', __('ui.flash.claim_approved_no_account'));

        $this->assertSame('approved', $claim->fresh()->status);
        $this->assertSame(0, MadrasahRepresentative::where('madrasah_id', $madrasah->id)->count(), 'No account was linked');
        $this->assertSame($before, $madrasah->fresh()->toArray(), 'Profile unchanged by claim approval');
    }

    public function test_admin_approving_claim_with_account_links_representative(): void
    {
        $madrasah = $this->madrasah();
        $user = User::factory()->create(['is_admin' => false]);
        $claim = Submission::create([
            'kind' => 'claim', 'status' => 'pending', 'madrasah_id' => $madrasah->id,
            'user_id' => $user->id,
            'claimant_name' => 'Test', 'claimant_phone' => '01711111111',
            'relation' => 'মুহতামিম', 'message' => 'দাবি করছি।',
        ]);

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.approve', $claim))
            ->assertRedirect()
            ->assertSessionHas('success', __('ui.flash.claim_approved'));

        $this->assertSame('approved', $claim->fresh()->status);
        $this->assertTrue(
            MadrasahRepresentative::where('user_id', $user->id)->where('madrasah_id', $madrasah->id)->exists(),
            'The claiming account is linked as representative'
        );
    }
}
