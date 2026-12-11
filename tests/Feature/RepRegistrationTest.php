<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Public madrasah registration (/nibondhon, Moin's spec §1).
 * Registration creates a representative account + a PENDING
 * submission — never a published madrasah. Only admin approval
 * creates the madrasah and links the rep; rejection shows the
 * reason on the rep's pending page.
 */
class RepRegistrationTest extends TestCase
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

    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Owner',
            'email' => 'owner-'.uniqid().'@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'madrasah_name' => 'New Test Madrasah',
            'madrasah_name_bn' => 'নতুন টেস্ট মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'address' => 'Test Road 1',
            'phone' => '01700000001',
        ], $overrides);
    }

    protected function register(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('rep.register.store'), $this->payload($overrides));
    }

    public function test_registration_page_loads(): void
    {
        $this->get(route('rep.register'))->assertOk()->assertSee('মাদ্রাসা নিবন্ধন');
    }

    public function test_registration_creates_pending_submission_and_nothing_public(): void
    {
        $email = 'owner-'.uniqid().'@example.com';

        $this->register(['email' => $email])
            ->assertRedirect(route('rep.pending'));

        $user = User::where('email', $email)->firstOrFail();
        $this->assertFalse($user->is_admin);
        $this->assertSame('representative', $user->role);

        $submission = Submission::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('new_madrasah', $submission->kind);
        $this->assertSame('pending', $submission->status);
        $this->assertSame('New Test Madrasah', $submission->name);

        // Nothing is published: no madrasah row, nothing in the
        // public listing, no public profile.
        $this->assertDatabaseMissing('madrasahs', ['name' => 'New Test Madrasah']);
        $this->get('/madrasahs')->assertDontSee('New Test Madrasah');
    }

    public function test_pending_rep_sees_the_waiting_page_not_the_dashboard(): void
    {
        $this->register();

        $this->get('/protinidhi')->assertRedirect(route('rep.pending'));
        $this->get(route('rep.pending'))->assertOk()->assertSee('অনুমোদনের অপেক্ষায়');
    }

    public function test_admin_approval_creates_the_madrasah_and_links_the_rep(): void
    {
        $email = 'owner-'.uniqid().'@example.com';
        $this->register(['email' => $email]);
        $submission = Submission::where('user_id', User::where('email', $email)->firstOrFail()->id)->firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.submissions.approve', $submission))
            ->assertRedirect();

        $madrasah = Madrasah::where('name', 'New Test Madrasah')->firstOrFail();
        $this->assertFalse($madrasah->verified); // approved, not verified yet
        $this->assertSame('approved', $submission->fresh()->status);

        // The rep is linked and can now manage the madrasah.
        $user = User::where('email', $email)->firstOrFail();
        $this->assertDatabaseHas('madrasah_representatives', [
            'user_id' => $user->id, 'madrasah_id' => $madrasah->id, 'status' => 'approved',
        ]);
        $this->actingAs($user)->get('/protinidhi')->assertOk()->assertSee('প্রতিনিধি ড্যাশবোর্ড');

        // After the admin verifies it, the profile is public.
        $this->actingAs($this->admin())->post(route('admin.madrasahs.verify', $madrasah));
        $this->assertTrue($madrasah->fresh()->verified);
        $this->get('/madrasahs/'.$madrasah->slug)->assertOk()->assertSee('New Test Madrasah');
    }

    public function test_admin_rejection_shows_the_reason_and_nothing_public(): void
    {
        $email = 'owner-'.uniqid().'@example.com';
        $this->register(['email' => $email]);
        $submission = Submission::where('user_id', User::where('email', $email)->firstOrFail()->id)->firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.submissions.reject', $submission), ['admin_notes' => 'ঠিকানা যাচাই করা যায়নি'])
            ->assertRedirect();

        $this->assertSame('rejected', $submission->fresh()->status);
        $this->assertSame('ঠিকানা যাচাই করা যায়নি', $submission->fresh()->admin_notes);
        $this->assertDatabaseMissing('madrasahs', ['name' => 'New Test Madrasah']);

        // The rep sees the rejection + reason on their pending page.
        $this->actingAs(User::where('email', $email)->firstOrFail())
            ->get(route('rep.pending'))->assertOk()
            ->assertSee('বাতিল')
            ->assertSee('ঠিকানা যাচাই করা যায়নি');
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $email = 'owner-'.uniqid().'@example.com';
        $this->register(['email' => $email]);

        $this->register(['email' => $email])->assertSessionHasErrors('email');
        $this->assertSame(1, User::where('email', $email)->count());
    }

    public function test_weak_password_is_rejected(): void
    {
        // Too short, and letters-only (no numbers) both fail the
        // strong-password rule: min 8 chars, letters + numbers.
        $this->register(['password' => 'short1', 'password_confirmation' => 'short1'])
            ->assertSessionHasErrors('password');
        $this->register(['password' => 'onlyletters', 'password_confirmation' => 'onlyletters'])
            ->assertSessionHasErrors('password');
        $this->assertSame(0, Submission::count());
    }
}
