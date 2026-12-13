<?php

namespace Tests\Feature;

use App\Mail\CoverDecisionMail;
use App\Mail\SubmissionDecisionMail;
use App\Mail\VerificationDecisionMail;
use App\Models\CoverRequest;
use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\Submission;
use App\Models\User;
use App\Models\VerificationRequest;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Decision emails for the remaining application types (Moin,
 * 13 Dec 2026): new-madrasah submissions, representative
 * registrations, profile claims, verification requests and
 * cover/logo requests. Notice/job/premium/update decisions
 * already mailed — see NotificationQueueTest.
 */
class DecisionEmailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
    }

    protected function admin(): User
    {
        return User::where('email', 'admin@madrasakhoj.com')->firstOrFail();
    }

    protected function district(): District
    {
        return District::where('slug', 'mymensingh')->firstOrFail();
    }

    protected function makeMadrasah(array $overrides = []): Madrasah
    {
        return Madrasah::create(array_merge([
            'name' => 'Test Madrasah Decision',
            'name_bn' => 'টেস্ট মাদ্রাসা সিদ্ধান্ত',
            'slug' => 'test-madrasah-decision-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
            'phone' => '01711111111',
        ], $overrides));
    }

    protected function makeUser(string $email): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);
    }

    protected function makeRep(Madrasah $madrasah): User
    {
        $user = $this->makeUser('rep-decision-'.$madrasah->id.'-'.uniqid().'@example.com');
        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $this->admin()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }

    protected function hasNotification(User $user, string $kind): bool
    {
        return User::find($user->id)->notifications
            ->contains(fn ($n) => ($n->data['kind'] ?? null) === $kind);
    }

    protected function submissionPayload(array $overrides = []): array
    {
        return array_merge([
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'name' => 'Decision Test Madrasah',
            'name_bn' => 'সিদ্ধান্ত টেস্ট মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'address' => 'Test Road, Mymensingh',
            'phone' => '01700000000',
        ], $overrides);
    }

    // --- Submissions ---

    public function test_guest_submission_rejection_emails_the_form_contact_with_reason(): void
    {
        Mail::fake();
        $submission = Submission::create($this->submissionPayload([
            'email' => 'guest-submitter@example.com',
        ]));

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.reject', $submission), ['admin_notes' => 'তথ্য অসম্পূর্ণ'])
            ->assertRedirect();

        Mail::assertQueued(SubmissionDecisionMail::class, function ($mail) {
            return $mail->hasTo('guest-submitter@example.com')
                && $mail->submission->status === 'rejected';
        });
        $html = (new SubmissionDecisionMail($submission->fresh()))->render();
        $this->assertStringContainsString('তথ্য অসম্পূর্ণ', $html);
    }

    public function test_guest_submission_without_email_rejects_without_mail_or_crash(): void
    {
        Mail::fake();
        $submission = Submission::create($this->submissionPayload());

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.reject', $submission))
            ->assertRedirect();

        $this->assertSame('rejected', $submission->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_rep_registration_approval_emails_account_and_notifies_in_app(): void
    {
        Mail::fake();
        $applicant = $this->makeUser('applicant-decision@example.com');
        $submission = Submission::create($this->submissionPayload([
            'user_id' => $applicant->id,
            'email' => 'madrasah-contact@example.com',
        ]));

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.approve', $submission))
            ->assertRedirect();

        // The account email wins over the madrasah contact email.
        Mail::assertQueued(SubmissionDecisionMail::class, function ($mail) {
            return $mail->hasTo('applicant-decision@example.com')
                && $mail->submission->status === 'approved'
                && $mail->madrasah !== null;
        });
        $this->assertTrue($this->hasNotification($applicant, 'submission.decided'));
    }

    public function test_claim_rejection_emails_the_claimant(): void
    {
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $claim = Submission::create([
            'kind' => 'claim', 'status' => 'pending', 'madrasah_id' => $madrasah->id,
            'claimant_name' => 'Test Claimant', 'claimant_phone' => '01711111111',
            'claimant_email' => 'claimant-decision@example.com',
            'relation' => 'মুহতামিম', 'message' => 'দাবি করছি।',
        ]);

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.reject', $claim), ['admin_notes' => 'প্রমাণ মেলেনি'])
            ->assertRedirect();

        Mail::assertQueued(SubmissionDecisionMail::class, function ($mail) {
            return $mail->hasTo('claimant-decision@example.com')
                && $mail->submission->kind === 'claim'
                && $mail->submission->status === 'rejected';
        });
    }

    public function test_guest_claim_approval_emails_claimant_to_register(): void
    {
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $claim = Submission::create([
            'kind' => 'claim', 'status' => 'pending', 'madrasah_id' => $madrasah->id,
            'claimant_name' => 'Test Claimant', 'claimant_phone' => '01711111111',
            'claimant_email' => 'claimant-approved@example.com',
            'relation' => 'মুহতামিম', 'message' => 'দাবি করছি।',
        ]);

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.approve', $claim))
            ->assertRedirect();

        Mail::assertQueued(SubmissionDecisionMail::class, function ($mail) {
            return $mail->hasTo('claimant-approved@example.com')
                && $mail->submission->status === 'approved';
        });
        $html = (new SubmissionDecisionMail($claim->fresh(), $madrasah))->render();
        $this->assertStringContainsString(route('rep.register'), $html);
    }

    // --- Verification requests ---

    public function test_verification_rejection_emails_and_notifies_the_rep(): void
    {
        Mail::fake();
        $madrasah = $this->makeMadrasah(['verified' => false]);
        $rep = $this->makeRep($madrasah);
        $request = VerificationRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $rep->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.verification-requests.reject', $request), ['notes' => 'কাগজপত্র বাকি'])
            ->assertRedirect();

        Mail::assertQueued(VerificationDecisionMail::class, function ($mail) use ($rep) {
            return $mail->hasTo($rep->email)
                && $mail->verificationRequest->status === 'rejected';
        });
        $this->assertTrue($this->hasNotification($rep, 'verification.decided'));
        $html = (new VerificationDecisionMail($request->fresh()))->render();
        $this->assertStringContainsString('কাগজপত্র বাকি', $html);
    }

    public function test_verifying_madrasah_emails_pending_verification_requester(): void
    {
        Mail::fake();
        $madrasah = $this->makeMadrasah(['verified' => false]);
        $rep = $this->makeRep($madrasah);
        VerificationRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $rep->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.madrasahs.verify', $madrasah))
            ->assertRedirect();

        $this->assertTrue((bool) $madrasah->fresh()->verified);
        Mail::assertQueued(VerificationDecisionMail::class, function ($mail) use ($rep) {
            return $mail->hasTo($rep->email)
                && $mail->verificationRequest->status === 'approved';
        });
        $this->assertTrue($this->hasNotification($rep, 'verification.decided'));
    }

    // --- Cover / logo requests ---

    public function test_cover_rejection_emails_and_notifies_the_rep(): void
    {
        Mail::fake();
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $coverRequest = CoverRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $rep->id,
            'path' => 'covers/pending/test.webp',
            'kind' => 'cover',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.cover-requests.reject', $coverRequest), ['admin_notes' => 'ছবি ঝাপসা'])
            ->assertRedirect();

        Mail::assertQueued(CoverDecisionMail::class, function ($mail) use ($rep) {
            return $mail->hasTo($rep->email)
                && $mail->coverRequest->status === 'rejected';
        });
        $this->assertTrue($this->hasNotification($rep, 'cover.decided'));
    }
}
