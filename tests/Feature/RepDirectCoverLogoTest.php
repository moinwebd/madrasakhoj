<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Representative logo/cover uploads are DIRECT since 10 Dec 2026
 * (Moin): no admin approval, 200 KB upload cap, removable by the
 * rep from the branding page. Admin uploads keep their own flow
 * (2 MB, auto-compressed to ≤200 KB WebP).
 */
class RepDirectCoverLogoTest extends TestCase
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
            'name' => 'Test Madrasah Direct',
            'name_bn' => 'টেস্ট মাদ্রাসা ডাইরেক্ট',
            'slug' => 'test-madrasah-direct-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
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

    public function test_cover_upload_over_200kb_is_rejected(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.cover-requests.store', $madrasah), [
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600)->size(201),
        ])->assertSessionHasErrors('cover');

        $this->assertNull($madrasah->fresh()->cover_image_path);
    }

    public function test_logo_upload_over_200kb_is_rejected(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.logo-requests.store', $madrasah), [
            'logo' => UploadedFile::fake()->image('logo.png', 400, 400)->size(250),
        ])->assertSessionHasErrors('logo');

        $this->assertNull($madrasah->fresh()->logo_image_path);
    }

    public function test_rep_can_remove_live_cover(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->actingAs($rep)->post(route('rep.cover-requests.store', $madrasah), [
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
        ]);

        $path = $madrasah->fresh()->cover_image_path;
        $this->assertNotNull($path);

        $this->actingAs($rep)
            ->delete(route('rep.cover-requests.destroy', $madrasah))
            ->assertRedirect()
            ->assertSessionHas('success', __('ui.flash.cover_removed'));

        $this->assertNull($madrasah->fresh()->cover_image_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_rep_can_remove_live_logo(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->actingAs($rep)->post(route('rep.logo-requests.store', $madrasah), [
            'logo' => UploadedFile::fake()->image('logo.png', 400, 400),
        ]);

        $path = $madrasah->fresh()->logo_image_path;
        $this->assertNotNull($path);

        $this->actingAs($rep)
            ->delete(route('rep.logo-requests.destroy', $madrasah))
            ->assertRedirect()
            ->assertSessionHas('success', __('ui.flash.logo_removed'));

        $this->assertNull($madrasah->fresh()->logo_image_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_rep_cannot_remove_cover_of_other_madrasah(): void
    {
        $mine = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'other-'.uniqid()]);
        $rep = $this->makeRep($mine);

        $this->actingAs($rep)
            ->delete(route('rep.cover-requests.destroy', $other))
            ->assertForbidden();
    }

    public function test_branding_page_shows_direct_upload_and_200kb_hint(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $html = $this->actingAs($rep)
            ->get(route('rep.madrasah.branding', $madrasah))
            ->assertOk()->getContent();

        $this->assertStringContainsString(__('ui.rep.logo_upload_btn'), $html);
        $this->assertStringContainsString(__('ui.rep.cover_upload_btn'), $html);
        $this->assertStringContainsString('২০০ KB', $html);
        $this->assertStringNotContainsString('অপেক্ষমাণ আছে', $html, 'No pending-approval text on the branding page');
    }

    /**
     * 200 KB or smaller: the upload applies IMMEDIATELY, with no
     * queue worker and no admin permission (Moin, 11 Dec 2026).
     * Queue::fake() proves the live image does not depend on any
     * background job running.
     */
    public function test_rep_cover_upload_applies_immediately_without_queue(): void
    {
        Queue::fake();

        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.cover-requests.store', $madrasah), [
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
        ])->assertRedirect();

        $fresh = $madrasah->fresh();
        $this->assertNotNull($fresh->cover_image_path);
        $this->assertEquals(
            __('ui.flash.cover_uploaded', ['size' => $fresh->cover_image_width]),
            session('success')
        );
        Queue::assertNothingPushed();
    }

    public function test_rep_logo_upload_applies_immediately_without_queue(): void
    {
        Queue::fake();

        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.logo-requests.store', $madrasah), [
            'logo' => UploadedFile::fake()->image('logo.png', 400, 400),
        ])->assertRedirect();

        $fresh = $madrasah->fresh();
        $this->assertNotNull($fresh->logo_image_path);
        $this->assertEquals(
            __('ui.flash.logo_uploaded', ['size' => $fresh->logo_image_width]),
            session('success')
        );
        Queue::assertNothingPushed();
    }
}
