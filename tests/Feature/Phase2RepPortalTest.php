<?php

namespace Tests\Feature;

use App\Models\ContactClick;
use App\Models\CoverRequest;
use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\MadrasahUpdateRequest;
use App\Models\Notice;
use App\Models\User;
use App\Models\VerificationHistory;
use App\Models\VerificationRequest;
use App\Support\ProfileCompletion;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2RepPortalTest extends TestCase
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

    protected function makeUser(string $email = 'rep@example.com'): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);
    }

    protected function makeRep(Madrasah $madrasah, ?User $user = null): User
    {
        $user ??= $this->makeUser('rep-'.$madrasah->id.'@example.com');
        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $this->admin()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }

    // --- Access control ---

    public function test_guest_is_redirected_from_rep_dashboard(): void
    {
        $this->get('/protinidhi')->assertRedirect('/login');
    }

    public function test_plain_user_gets_403_on_rep_dashboard(): void
    {
        $this->actingAs($this->makeUser())->get('/protinidhi')->assertForbidden();
    }

    public function test_admin_gets_403_on_rep_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/protinidhi')->assertForbidden();
    }

    public function test_rep_dashboard_loads_with_completion(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $response = $this->actingAs($rep)->get('/protinidhi');

        $response->assertOk();
        $response->assertSee($madrasah->name_bn);
        $response->assertSee('প্রোফাইল সম্পূর্ণ');
    }

    public function test_rep_cannot_open_other_madrasah_update_form(): void
    {
        $mine = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'other-'.uniqid()]);
        $rep = $this->makeRep($mine);

        $this->actingAs($rep)
            ->get(route('rep.update-requests.create', $other))
            ->assertForbidden();
    }

    public function test_rep_cannot_open_admin_dashboard(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->get($this->adminUrl())->assertNotFound();
    }

    // --- Profile completion ---

    public function test_profile_completion_lists_missing_fields(): void
    {
        $madrasah = $this->makeMadrasah([
            'email' => null,
            'website' => null,
            'departments' => null,
            'facilities' => null,
            'boards' => null,
            'admission_info' => null,
        ]);

        $result = ProfileCompletion::for($madrasah);

        $this->assertLessThan(100, $result['percent']);
        $this->assertContains('ইমেইল', $result['missing']);
        $this->assertContains('ওয়েবসাইট', $result['missing']);
        $this->assertContains('কভার ছবি', $result['missing']);
        $this->assertNotContains('ফোন', $result['missing']);
    }

    // --- Update requests ---

    public function test_update_request_does_not_change_profile_until_approved(): void
    {
        $madrasah = $this->makeMadrasah(['phone' => '01711111111']);
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.update-requests.store', $madrasah), [
            'phone' => '01822222222',
            'email' => 'alpha@example.com',
            'admission_open' => '0',
            'residential' => '0',
        ])->assertRedirect();

        $this->assertSame('01711111111', $madrasah->fresh()->phone);
        $this->assertSame(1, MadrasahUpdateRequest::pending()->count());
        $this->assertSame(
            ['phone' => '01822222222'],
            MadrasahUpdateRequest::first()->changes
        );
    }

    public function test_update_request_with_no_changes_is_rejected(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.update-requests.store', $madrasah), [
            'phone' => $madrasah->phone,
            'email' => $madrasah->email,
            'website' => $madrasah->website,
            'admission_open' => '0',
            'residential' => '0',
        ])->assertSessionHas('error');

        $this->assertSame(0, MadrasahUpdateRequest::count());
    }

    public function test_admin_approving_update_request_applies_changes_and_logs_history(): void
    {
        $madrasah = $this->makeMadrasah(['phone' => '01711111111']);
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.update-requests.store', $madrasah), [
            'phone' => '01822222222',
            'email' => 'alpha@example.com',
            'admission_open' => '1',
            'residential' => '0',
        ]);

        $request = MadrasahUpdateRequest::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.update-requests.approve', $request))
            ->assertRedirect();

        $this->assertSame('01822222222', $madrasah->fresh()->phone);
        $this->assertTrue($madrasah->fresh()->admission_open);
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertTrue(
            VerificationHistory::where('madrasah_id', $madrasah->id)
                ->where('action', 'updated')->exists()
        );
    }

    public function test_update_request_cannot_change_identity_fields(): void
    {
        $madrasah = $this->makeMadrasah(['phone' => '01711111111']);
        $rep = $this->makeRep($madrasah);

        // Name, type, district and EIIN are admin-only: posting them
        // alongside a real change must not touch them.
        $this->actingAs($rep)->post(route('rep.update-requests.store', $madrasah), [
            'phone' => '01822222222',
            'email' => 'alpha@example.com',
            'name' => 'Changed Name',
            'name_bn' => 'বদলানো নাম',
            'type' => 'alia',
            'district' => $this->district('dhaka')->id,
            'admission_open' => '0',
            'residential' => '0',
        ])->assertRedirect();

        $this->assertSame(
            ['phone' => '01822222222'],
            MadrasahUpdateRequest::first()->changes
        );

        $fresh = $madrasah->fresh();
        $this->assertSame('Test Madrasah Alpha', $fresh->name);
        $this->assertSame('qawmi', $fresh->type);
        $this->assertSame($this->district()->id, $fresh->district_id);
    }

    public function test_admin_rejecting_update_request_leaves_profile_untouched(): void
    {
        $madrasah = $this->makeMadrasah(['phone' => '01711111111']);
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.update-requests.store', $madrasah), [
            'phone' => '01822222222',
            'email' => 'alpha@example.com',
            'admission_open' => '0',
            'residential' => '0',
        ]);

        $request = MadrasahUpdateRequest::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.update-requests.reject', $request), ['admin_notes' => 'তথ্য মেলেনি'])
            ->assertRedirect();

        $this->assertSame('01711111111', $madrasah->fresh()->phone);
        $this->assertSame('rejected', $request->fresh()->status);
    }

    public function test_rep_gets_404_on_approving_own_update_request(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.update-requests.store', $madrasah), [
            'phone' => '01822222222',
            'email' => 'alpha@example.com',
            'admission_open' => '0',
            'residential' => '0',
        ]);

        $request = MadrasahUpdateRequest::firstOrFail();

        $this->actingAs($rep)
            ->post(route('admin.update-requests.approve', $request))
            ->assertNotFound();
    }

    // --- Cover uploads (direct since 10 Dec 2026: no approval) ---

    public function test_rep_cover_upload_applies_live_without_approval(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.cover-requests.store', $madrasah), [
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
        ])->assertRedirect();

        $this->assertEquals(
            __('ui.flash.cover_uploaded', ['size' => $madrasah->fresh()->cover_image_width]),
            session('success')
        );

        // No pending request and no admin step — the live cover is set.
        $this->assertSame(0, CoverRequest::pending()->count());
        $fresh = $madrasah->fresh();
        $this->assertNotNull($fresh->cover_image_path);
        $this->assertSame('covers/', substr($fresh->cover_image_path, 0, 7));
        Storage::disk('public')->assertExists($fresh->cover_image_path);
    }

    public function test_admin_approving_cover_request_swaps_live_cover(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        // Old pending request (filed before direct uploads): the
        // admin review flow still handles it.
        $pending = $this->makePendingRequest($madrasah, $rep, 'cover');
        $pendingPath = $pending->path;

        $this->actingAs($this->admin())
            ->post(route('admin.cover-requests.approve', $pending))
            ->assertRedirect();

        $this->assertSame('approved', $pending->fresh()->status);
        $fresh = $madrasah->fresh();
        $this->assertSame('covers/'.basename($pendingPath), $fresh->cover_image_path);
        Storage::disk('public')->assertExists($fresh->cover_image_path);
        Storage::disk('public')->assertMissing($pendingPath);
    }

    public function test_admin_rejecting_cover_request_deletes_pending_file(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $pending = $this->makePendingRequest($madrasah, $rep, 'cover');

        $this->actingAs($this->admin())
            ->post(route('admin.cover-requests.reject', $pending))
            ->assertRedirect();

        $this->assertSame('rejected', $pending->fresh()->status);
        $this->assertNull($madrasah->fresh()->cover_image_path);
        Storage::disk('public')->assertMissing($pending->path);
    }

    /** Fabricate a pre-change pending cover/logo request + its file. */
    protected function makePendingRequest(Madrasah $madrasah, User $user, string $kind = 'cover'): CoverRequest
    {
        $base = $kind === 'logo' ? 'logos' : 'covers';
        $path = $base.'/pending/test-'.uniqid().'.webp';
        Storage::disk('public')->put($path, UploadedFile::fake()->image('x.jpg', 800, 600)->get());

        return CoverRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $user->id,
            'path' => $path,
            'width' => 800,
            'height' => 600,
            'status' => 'pending',
            'kind' => $kind,
        ]);
    }

    public function test_guest_cannot_upload_cover_request(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->post(route('rep.cover-requests.store', $madrasah), [
            'cover' => UploadedFile::fake()->image('cover.jpg'),
        ])->assertRedirect('/login');
    }

    // --- Notices ---

    public function test_rep_notice_stays_draft_and_is_not_public(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.notices.store', $madrasah), [
            'title' => 'ভর্তি বিজ্ঞপ্তি',
            'body' => 'নতুন শিক্ষাবর্ষে ভর্তি চলছে।',
        ])->assertRedirect();

        $notice = Notice::firstOrFail();
        $this->assertSame('draft', $notice->status);
        // The page heading itself is "ভর্তি বিজ্ঞপ্তি", so check the
        // notice BODY text is not shown.
        $this->get('/notices')->assertDontSee('নতুন শিক্ষাবর্ষে ভর্তি চলছে।');
    }

    public function test_rep_cannot_create_notice_for_other_madrasah(): void
    {
        $mine = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'other-'.uniqid()]);
        $rep = $this->makeRep($mine);

        $this->actingAs($rep)->post(route('rep.notices.store', $other), [
            'title' => 'ভর্তি বিজ্ঞপ্তি',
            'body' => 'নতুন শিক্ষাবর্ষে ভর্তি চলছে।',
        ])->assertForbidden();

        $this->assertSame(0, Notice::count());
    }

    public function test_admin_publishing_rep_notice_shows_it_publicly(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.notices.store', $madrasah), [
            'title' => 'ভর্তি বিজ্ঞপ্তি',
            'body' => 'নতুন শিক্ষাবর্ষে ভর্তি চলছে।',
        ]);

        $notice = Notice::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.notices.publish', $notice))
            ->assertRedirect();

        $this->assertSame('published', $notice->fresh()->status);
        $this->get('/notices')->assertSee('নতুন শিক্ষাবর্ষে ভর্তি চলছে।');
    }

    // --- Verification requests ---

    public function test_verification_request_appears_and_resolves_on_verify(): void
    {
        $madrasah = $this->makeMadrasah(['verified' => false]);
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)
            ->post(route('rep.verification-requests.store', $madrasah), ['notes' => 'সব তথ্য ঠিক আছে।'])
            ->assertRedirect();

        $this->assertSame(1, VerificationRequest::pending()->count());

        $this->actingAs($this->admin())
            ->get(route('admin.verification.index'))
            ->assertOk()
            ->assertSee($madrasah->name_bn);

        $this->actingAs($this->admin())
            ->post(route('admin.madrasahs.verify', $madrasah))
            ->assertRedirect();

        $this->assertTrue($madrasah->fresh()->verified);
        $this->assertSame('approved', VerificationRequest::first()->status);
        $this->assertSame(0, VerificationRequest::pending()->count());
    }

    public function test_duplicate_verification_request_is_blocked(): void
    {
        $madrasah = $this->makeMadrasah(['verified' => false]);
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.verification-requests.store', $madrasah));
        $this->actingAs($rep)
            ->post(route('rep.verification-requests.store', $madrasah))
            ->assertSessionHas('error');

        $this->assertSame(1, VerificationRequest::count());
    }

    // --- Admin linking ---

    public function test_admin_links_representative_by_email(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->actingAs($this->admin())->post(route('admin.representatives.store', $madrasah), [
            'name' => 'প্রতিনিধি করিম',
            'email' => 'karim@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect();

        $user = User::where('email', 'karim@example.com')->firstOrFail();
        $this->assertFalse((bool) $user->is_admin);
        $this->assertTrue(
            MadrasahRepresentative::where('user_id', $user->id)
                ->where('madrasah_id', $madrasah->id)
                ->where('status', 'approved')->exists()
        );

        $this->actingAs($user)->get('/protinidhi')->assertOk();
    }

    public function test_admin_cannot_link_admin_account_as_representative(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->actingAs($this->admin())->post(route('admin.representatives.store', $madrasah), [
            'name' => 'অ্যাডমিন',
            'email' => 'admin@madrasakhoj.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHas('error');

        $this->assertSame(0, MadrasahRepresentative::count());
    }

    // --- Analytics ---

    public function test_profile_view_counts_once_per_session(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->get(route('madrasahs.show', $madrasah->slug))->assertOk();
        $this->assertSame(1, $madrasah->fresh()->views_count);

        $this->get(route('madrasahs.show', $madrasah->slug))->assertOk();
        $this->assertSame(1, $madrasah->fresh()->views_count);
    }

    public function test_bot_profile_view_is_not_counted(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])
            ->get(route('madrasahs.show', $madrasah->slug))
            ->assertOk();

        $this->assertSame(0, $madrasah->fresh()->views_count);
    }

    public function test_contact_click_counts_once_and_redirects_to_phone(): void
    {
        $madrasah = $this->makeMadrasah();

        $response = $this->get(route('madrasahs.contact', [$madrasah->slug, 'phone']));
        $response->assertRedirect('tel:01711111111');
        $this->assertSame(1, ContactClick::where('channel', 'phone')->count());

        $this->get(route('madrasahs.contact', [$madrasah->slug, 'phone']));
        $this->assertSame(1, ContactClick::where('channel', 'phone')->count());
    }

    public function test_contact_click_for_bot_is_not_counted(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])
            ->get(route('madrasahs.contact', [$madrasah->slug, 'website']))
            ->assertRedirect('https://alpha.example.com');

        $this->assertSame(0, ContactClick::count());
    }

    public function test_contact_click_with_unknown_channel_is_404(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->get(route('madrasahs.contact', [$madrasah->slug, 'fax']))->assertNotFound();
    }

    public function test_rep_dashboard_shows_analytics_totals(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->get(route('madrasahs.show', $madrasah->slug));
        $this->get(route('madrasahs.contact', [$madrasah->slug, 'phone']));

        $response = $this->actingAs($rep)->get('/protinidhi');
        $response->assertOk();
        $response->assertSee('প্রোফাইল দেখা');
        $response->assertSee('ফোনে ক্লিক');
    }
}
