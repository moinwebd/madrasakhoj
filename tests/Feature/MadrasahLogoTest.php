<?php

namespace Tests\Feature;

use App\Models\CoverRequest;
use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\User;
use App\Support\CoverImage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Madrasah logo: ONE logo per madrasah (not a gallery), shown in
 * the profile header overlapping the cover. Mirrors the cover
 * flow: admin upload/remove, rep direct uploads (no approval since
 * 10 Dec 2026, 200 KB cap), same queued compression — max 512px
 * wide, WebP of 200 KB or less, and a transparent PNG keeps its
 * transparency. No logo in the seed data — a profile without one
 * shows the default icon, never a fake logo; no cover shows a
 * branded emerald band, never a generic photo. Old pending logo
 * requests can still be approved/rejected by the admin.
 */
class MadrasahLogoTest extends TestCase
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
            'name' => 'Test Madrasah Logo',
            'name_bn' => 'টেস্ট মাদ্রাসা লোগো',
            'slug' => 'test-madrasah-logo-'.uniqid(),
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

    protected function uploadLogo(Madrasah $madrasah, ?UploadedFile $file = null)
    {
        $file ??= UploadedFile::fake()->image('logo.png', 400, 400);

        return $this->actingAs($this->admin())->post(
            route('admin.madrasahs.logo.store', $madrasah),
            ['logo' => $file]
        );
    }

    /** A real, noisy JPEG — hard to compress, so it exercises the step-down. */
    protected function noisyJpeg(int $width, int $height, int $quality = 92): UploadedFile
    {
        $img = imagecreatetruecolor($width, $height);
        for ($y = 0; $y < $height; $y += 4) {
            for ($x = 0; $x < $width; $x += 4) {
                $c = imagecolorallocate($img, random_int(0, 255), random_int(0, 255), random_int(0, 255));
                imagefilledrectangle($img, $x, $y, $x + 3, $y + 3, $c);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'logo').'.jpg';
        imagejpeg($img, $path, $quality);
        imagedestroy($img);

        return new UploadedFile($path, 'logo.jpg', 'image/jpeg', null, true);
    }

    /** A PNG with a transparent background and an opaque square. */
    protected function transparentPng(int $size = 400): UploadedFile
    {
        $img = imagecreatetruecolor($size, $size);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $transparent);
        $green = imagecolorallocatealpha($img, 6, 95, 70, 0);
        imagefilledrectangle($img, (int) ($size * 0.25), (int) ($size * 0.25), (int) ($size * 0.75), (int) ($size * 0.75), $green);
        $path = tempnam(sys_get_temp_dir(), 'logo').'.png';
        imagepng($img, $path);
        imagedestroy($img);

        return new UploadedFile($path, 'logo.png', 'image/png', null, true);
    }

    // --- Access control ---

    public function test_guest_is_redirected_to_login_from_logo_upload(): void
    {
        // Guests are sent to the admin login page from admin routes
        // (Moin, 10 Dec 2026); only logged-in non-admins get a 404.
        $madrasah = $this->makeMadrasah();

        $this->post(route('admin.madrasahs.logo.store', $madrasah), [
            'logo' => UploadedFile::fake()->image('logo.png', 400, 400),
        ])->assertRedirect($this->adminUrl());
    }

    public function test_non_admin_user_gets_404_on_logo_upload_or_remove(): void
    {
        $madrasah = $this->makeMadrasah();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.madrasahs.logo.store', $madrasah), [
            'logo' => UploadedFile::fake()->image('logo.png', 400, 400),
        ])->assertNotFound();

        $this->actingAs($user)->delete(route('admin.madrasahs.logo.destroy', $madrasah))
            ->assertNotFound();
    }

    public function test_rep_gets_404_on_admin_logo_upload(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('admin.madrasahs.logo.store', $madrasah), [
            'logo' => UploadedFile::fake()->image('logo.png', 400, 400),
        ])->assertNotFound();
    }

    // --- Validation ---

    public function test_non_image_file_is_rejected(): void
    {
        $madrasah = $this->makeMadrasah();

        $response = $this->uploadLogo($madrasah, UploadedFile::fake()->create('evil.txt', 10, 'text/plain'));

        $response->assertSessionHasErrors('logo');
        $this->assertNull($madrasah->fresh()->logo_image_path);
    }

    public function test_oversized_file_is_rejected(): void
    {
        $madrasah = $this->makeMadrasah();

        $big = $this->noisyJpeg(2000, 1500, 92);
        clearstatcache(true, $big->getPathname());
        $this->assertGreaterThan(2048 * 1024, filesize($big->getPathname()));

        $response = $this->uploadLogo($madrasah, $big);

        $response->assertSessionHasErrors('logo');
        $this->assertNull($madrasah->fresh()->logo_image_path);
    }

    // --- Conversion ---

    public function test_upload_converts_to_webp_within_size_limits(): void
    {
        $madrasah = $this->makeMadrasah();

        $response = $this->uploadLogo($madrasah, UploadedFile::fake()->image('logo.png', 800, 800));

        $response->assertRedirect();
        $madrasah = $madrasah->fresh();

        $this->assertNotNull($madrasah->logo_image_path);
        $this->assertStringEndsWith('.webp', $madrasah->logo_image_path);
        $this->assertStringStartsWith('logos/', $madrasah->logo_image_path);
        $this->assertSame(512, $madrasah->logo_image_width);
        $this->assertSame(512, $madrasah->logo_image_height);
        $this->assertTrue(Storage::disk('public')->exists($madrasah->logo_image_path));

        $stored = Storage::disk('public')->get($madrasah->logo_image_path);
        $this->assertSame('image/webp', getimagesizefromstring($stored)['mime']);
        $this->assertLessThanOrEqual(200 * 1024, strlen($stored));
    }

    public function test_large_upload_is_accepted_and_auto_compressed(): void
    {
        $madrasah = $this->makeMadrasah();

        // A real noisy JPEG of ~1.6 MB — over 200 KB but under the
        // 2 MB upload max — must be ACCEPTED and compressed.
        $large = $this->noisyJpeg(1600, 900, 92);
        clearstatcache(true, $large->getPathname());
        $size = filesize($large->getPathname());
        $this->assertGreaterThan(200 * 1024, $size);
        $this->assertLessThan(2048 * 1024, $size);

        $response = $this->uploadLogo($madrasah, $large);

        $response->assertRedirect();
        $madrasah = $madrasah->fresh();
        $this->assertNotNull($madrasah->logo_image_path);
        $this->assertLessThanOrEqual(200 * 1024, strlen(Storage::disk('public')->get($madrasah->logo_image_path)));
    }

    public function test_transparent_png_keeps_its_transparency(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->uploadLogo($madrasah, $this->transparentPng(400))->assertRedirect();

        $stored = Storage::disk('public')->get($madrasah->fresh()->logo_image_path);
        $img = imagecreatefromstring($stored);
        $this->assertNotFalse($img);
        // Corner pixel: fully transparent in the source, still
        // transparent in the WebP. Centre pixel: opaque green.
        $corner = imagecolorsforindex($img, imagecolorat($img, 0, 0));
        $centre = imagecolorsforindex($img, imagecolorat($img, 200, 200));
        $this->assertSame(127, $corner['alpha']);
        $this->assertSame(0, $centre['alpha']);
        imagedestroy($img);
    }

    public function test_small_image_is_not_upscaled(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->uploadLogo($madrasah, UploadedFile::fake()->image('small.png', 200, 200))
            ->assertRedirect();

        $madrasah = $madrasah->fresh();
        $this->assertSame(200, $madrasah->logo_image_width);
        $this->assertSame(200, $madrasah->logo_image_height);
    }

    public function test_replacing_a_logo_deletes_the_old_file(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->uploadLogo($madrasah, UploadedFile::fake()->image('one.png', 400, 400));
        $oldPath = $madrasah->fresh()->logo_image_path;
        $this->assertTrue(Storage::disk('public')->exists($oldPath));

        $this->uploadLogo($madrasah, UploadedFile::fake()->image('two.png', 400, 400));
        $newPath = $madrasah->fresh()->logo_image_path;

        $this->assertNotSame($oldPath, $newPath);
        $this->assertFalse(Storage::disk('public')->exists($oldPath));
        $this->assertTrue(Storage::disk('public')->exists($newPath));
    }

    public function test_remove_logo_deletes_file_and_nulls_fields(): void
    {
        $madrasah = $this->makeMadrasah();
        $this->uploadLogo($madrasah, UploadedFile::fake()->image('logo.png', 400, 400));
        $path = $madrasah->fresh()->logo_image_path;

        $this->actingAs($this->admin())
            ->delete(route('admin.madrasahs.logo.destroy', $madrasah))
            ->assertRedirect();

        $madrasah = $madrasah->fresh();
        $this->assertNull($madrasah->logo_image_path);
        $this->assertNull($madrasah->logo_image_width);
        $this->assertNull($madrasah->logo_image_height);
        $this->assertFalse(Storage::disk('public')->exists($path));
    }

    // --- Display ---

    public function test_logo_shows_in_profile_header_when_present(): void
    {
        $madrasah = $this->makeMadrasah();
        $this->uploadLogo($madrasah, UploadedFile::fake()->image('logo.png', 400, 400));
        $path = $madrasah->fresh()->logo_image_path;

        $this->get(route('madrasahs.show', $madrasah->slug))
            ->assertOk()
            ->assertSee($path)
            ->assertSee('object-contain', false)
            ->assertDontSee('data-logo-fallback', false)
            ->assertSee('property="og:image" content="http://localhost/storage/'.$path.'"', false);
    }

    public function test_logo_url_is_relative_so_app_url_cannot_break_images(): void
    {
        // Same APP_URL cause as the cover (Moin, 11 Dec 2026): the
        // <img> URL must be host-independent; only OG keeps an
        // absolute URL.
        $madrasah = $this->makeMadrasah();
        $this->uploadLogo($madrasah, UploadedFile::fake()->image('logo.png', 400, 400));
        $path = $madrasah->fresh()->logo_image_path;

        $this->assertSame('/storage/'.$path, $madrasah->fresh()->logoImageUrl());

        $this->get(route('madrasahs.show', $madrasah->slug))
            ->assertOk()
            ->assertSee('src="/storage/'.$path.'"', false)
            ->assertSee('property="og:image" content="http://localhost/storage/'.$path.'"', false);
    }

    public function test_default_icon_and_branded_band_show_when_nothing_uploaded(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->get(route('madrasahs.show', $madrasah->slug))
            ->assertOk()
            ->assertSee('data-logo-fallback', false)
            ->assertDontSee('data-cover-fallback', false)
            ->assertDontSee('storage/logos')
            ->assertDontSee('storage/covers');
    }

    public function test_logo_is_og_image_when_there_is_no_cover(): void
    {
        $madrasah = $this->makeMadrasah();
        $this->uploadLogo($madrasah, UploadedFile::fake()->image('logo.png', 400, 400));
        $path = $madrasah->fresh()->logo_image_path;

        $this->get(route('madrasahs.show', $madrasah->slug))
            ->assertOk()
            ->assertSee('property="og:image" content="http://localhost/storage/'.$path.'"', false);
    }

    // --- Rep direct uploads (no approval since 10 Dec 2026) ---

    public function test_rep_logo_upload_applies_live_without_approval(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.logo-requests.store', $madrasah), [
            'logo' => UploadedFile::fake()->image('logo.png', 400, 400),
        ])->assertRedirect();

        $this->assertEquals(
            __('ui.flash.logo_uploaded', ['size' => $madrasah->fresh()->logo_image_width]),
            session('success')
        );

        $this->assertSame(0, CoverRequest::pending()->ofKind('logo')->count());
        $fresh = $madrasah->fresh();
        $this->assertNotNull($fresh->logo_image_path);
        $this->assertSame('logos/', substr($fresh->logo_image_path, 0, 6));
        Storage::disk('public')->assertExists($fresh->logo_image_path);
    }

    public function test_admin_approving_logo_request_swaps_live_logo(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        // Old pending request (filed before direct uploads): the
        // admin review flow still handles it.
        $pending = $this->makePendingRequest($madrasah, $rep, 'logo');
        $pendingPath = $pending->path;

        $this->actingAs($this->admin())
            ->post(route('admin.cover-requests.approve', $pending))
            ->assertRedirect();

        $this->assertSame('approved', $pending->fresh()->status);
        $fresh = $madrasah->fresh();
        $this->assertSame('logos/'.basename($pendingPath), $fresh->logo_image_path);
        $this->assertNull($fresh->cover_image_path);
        Storage::disk('public')->assertExists($fresh->logo_image_path);
        Storage::disk('public')->assertMissing($pendingPath);
    }

    public function test_admin_rejecting_logo_request_deletes_pending_file(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $pending = $this->makePendingRequest($madrasah, $rep, 'logo');

        $this->actingAs($this->admin())
            ->post(route('admin.cover-requests.reject', $pending))
            ->assertRedirect();

        $this->assertSame('rejected', $pending->fresh()->status);
        $this->assertNull($madrasah->fresh()->logo_image_path);
        Storage::disk('public')->assertMissing($pending->path);
    }

    public function test_rep_cannot_upload_logo_for_other_madrasah(): void
    {
        $mine = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'other-'.uniqid()]);
        $rep = $this->makeRep($mine);

        $this->actingAs($rep)->post(route('rep.logo-requests.store', $other), [
            'logo' => UploadedFile::fake()->image('logo.png', 400, 400),
        ])->assertForbidden();
    }

    public function test_cover_and_logo_uploads_do_not_clear_each_other(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        // Uploading a logo then a cover leaves both live, and
        // re-uploading the logo replaces only the logo.
        $this->actingAs($rep)->post(route('rep.logo-requests.store', $madrasah), [
            'logo' => UploadedFile::fake()->image('logo.png', 400, 400),
        ]);
        $this->actingAs($rep)->post(route('rep.cover-requests.store', $madrasah), [
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
        ]);

        $this->assertSame(0, CoverRequest::pending()->count());
        $fresh = $madrasah->fresh();
        $this->assertNotNull($fresh->logo_image_path);
        $this->assertNotNull($fresh->cover_image_path);
        $coverPath = $fresh->cover_image_path;
        $logoPath = $fresh->logo_image_path;

        $this->actingAs($rep)->post(route('rep.logo-requests.store', $madrasah), [
            'logo' => UploadedFile::fake()->image('logo2.png', 400, 400),
        ]);

        $fresh = $madrasah->fresh();
        $this->assertSame($coverPath, $fresh->cover_image_path, 'Cover untouched by a logo re-upload');
        $this->assertNotSame($logoPath, $fresh->logo_image_path, 'Logo replaced');
        Storage::disk('public')->assertMissing($logoPath, 'Old logo file deleted');
        Storage::disk('public')->assertExists($fresh->logo_image_path);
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

    // --- Logging ---

    public function test_logo_upload_and_removal_are_logged(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->uploadLogo($madrasah, UploadedFile::fake()->image('logo.png', 400, 400));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'madrasah.logo.upload',
            'subject_type' => Madrasah::class,
            'subject_id' => $madrasah->id,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.madrasahs.logo.destroy', $madrasah));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'madrasah.logo.remove',
            'subject_type' => Madrasah::class,
            'subject_id' => $madrasah->id,
        ]);
    }
}
