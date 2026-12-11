<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\User;
use App\Support\CoverImage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Cover image: ONE compressed photo per madrasah (not a gallery).
 * Admin-only upload/remove; converted to WebP (max 1200px, ~200 KB)
 * with plain PHP GD. No cover exists in the seed data — nothing is
 * shown on a profile without one, never a placeholder.
 */
class CoverImageTest extends TestCase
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
            'name' => 'Test Madrasah Cover',
            'name_bn' => 'টেস্ট মাদ্রাসা কভার',
            'slug' => 'test-madrasah-cover-' . uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
        ], $overrides));
    }

    /** A real, noisy JPEG — hard to compress, so it exercises the quality step-down. */
    protected function noisyJpeg(int $width, int $height, int $quality = 92): UploadedFile
    {
        $img = imagecreatetruecolor($width, $height);
        for ($y = 0; $y < $height; $y += 4) {
            for ($x = 0; $x < $width; $x += 4) {
                $c = imagecolorallocate($img, random_int(0, 255), random_int(0, 255), random_int(0, 255));
                imagefilledrectangle($img, $x, $y, $x + 3, $y + 3, $c);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'cover') . '.jpg';
        imagejpeg($img, $path, $quality);
        imagedestroy($img);

        return new UploadedFile($path, 'cover.jpg', 'image/jpeg', null, true);
    }

    protected function uploadCover(Madrasah $madrasah, ?UploadedFile $file = null)
    {
        $file ??= UploadedFile::fake()->image('cover.jpg', 1600, 900);

        return $this->actingAs($this->admin())->post(
            route('admin.madrasahs.cover.store', $madrasah),
            ['cover' => $file]
        );
    }

    // --- Access control ---

    public function test_guest_is_redirected_to_login_from_cover_upload(): void
    {
        // Guests are sent to the admin login page from admin routes
        // (Moin, 10 Dec 2026); only logged-in non-admins get a 404.
        $madrasah = $this->makeMadrasah();

        $this->post(route('admin.madrasahs.cover.store', $madrasah), [
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
        ])->assertRedirect($this->adminUrl());
    }

    public function test_non_admin_user_gets_404_on_cover_upload_or_remove(): void
    {
        $madrasah = $this->makeMadrasah();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.madrasahs.cover.store', $madrasah), [
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
        ])->assertNotFound();

        $this->actingAs($user)->delete(route('admin.madrasahs.cover.destroy', $madrasah))
            ->assertNotFound();
    }

    // --- Validation ---

    public function test_non_image_file_is_rejected(): void
    {
        $madrasah = $this->makeMadrasah();

        $response = $this->uploadCover($madrasah, UploadedFile::fake()->create('evil.txt', 10, 'text/plain'));

        $response->assertSessionHasErrors('cover');
        $this->assertNull($madrasah->fresh()->cover_image_path);
    }

    public function test_oversized_file_is_rejected(): void
    {
        $madrasah = $this->makeMadrasah();

        // Upload max is 2 MB. A real noisy JPEG (~3.4 MB) is rejected
        // by the max:2048 rule — for size, not mime.
        $big = $this->noisyJpeg(2000, 1500, 92);
        clearstatcache(true, $big->getPathname());
        $this->assertGreaterThan(2048 * 1024, filesize($big->getPathname()));

        $response = $this->uploadCover($madrasah, $big);

        $response->assertSessionHasErrors('cover');
        $this->assertNull($madrasah->fresh()->cover_image_path);
    }

    public function test_large_upload_is_accepted_and_auto_compressed(): void
    {
        $madrasah = $this->makeMadrasah();

        // A real noisy JPEG of ~1.6 MB — over 200 KB but under the
        // 2 MB upload max — must be ACCEPTED and compressed to a
        // WebP of 200 KB or less (Moin, 9 Dec 2026 15:26).
        $large = $this->noisyJpeg(1600, 900, 92);
        clearstatcache(true, $large->getPathname());
        $size = filesize($large->getPathname());
        $this->assertGreaterThan(200 * 1024, $size);
        $this->assertLessThan(2048 * 1024, $size);

        $response = $this->uploadCover($madrasah, $large);

        $response->assertRedirect();
        $madrasah = $madrasah->fresh();
        $this->assertNotNull($madrasah->cover_image_path);
        $this->assertStringEndsWith('.webp', $madrasah->cover_image_path);
        $stored = Storage::disk('public')->get($madrasah->cover_image_path);
        $this->assertLessThanOrEqual(200 * 1024, strlen($stored));
    }

    // --- Conversion ---

    public function test_upload_converts_to_webp_within_size_limits(): void
    {
        $madrasah = $this->makeMadrasah();

        // Fake image (small, fits the 200 KB upload limit) at 1600x900.
        $response = $this->uploadCover($madrasah, UploadedFile::fake()->image('cover.jpg', 1600, 900));

        $response->assertRedirect();
        $madrasah = $madrasah->fresh();

        $this->assertNotNull($madrasah->cover_image_path);
        $this->assertStringEndsWith('.webp', $madrasah->cover_image_path);
        $this->assertStringStartsWith('covers/', $madrasah->cover_image_path);
        $this->assertSame(1200, $madrasah->cover_image_width);
        $this->assertSame(675, $madrasah->cover_image_height);
        $this->assertTrue(Storage::disk('public')->exists($madrasah->cover_image_path));

        $stored = Storage::disk('public')->get($madrasah->cover_image_path);
        $this->assertSame('image/webp', getimagesizefromstring($stored)['mime']);
        $this->assertLessThanOrEqual(200 * 1024, strlen($stored));
    }

    public function test_noisy_photo_steps_down_to_fit_200kb(): void
    {
        // The converter itself (called directly, bypassing the HTTP
        // 2 MB upload limit): a very large, noisy photo that would
        // exceed 200 KB at 1200px steps its width down (1200 → 1000
        // → 800 → 640) until the WebP output fits, keeping the 4:3
        // aspect ratio.
        $result = CoverImage::store($this->noisyJpeg(2400, 1800, 92), 'test-madrasah-cover');

        $this->assertStringEndsWith('.webp', $result['path']);
        $this->assertContains($result['width'], [1200, 1000, 800, 640]);
        $this->assertEqualsWithDelta($result['width'] * 3 / 4, $result['height'], 1);
        $this->assertLessThanOrEqual(200 * 1024, $result['bytes']);
        $this->assertTrue(Storage::disk('public')->exists($result['path']));
    }

    public function test_small_image_is_not_upscaled(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->uploadCover($madrasah, UploadedFile::fake()->image('small.jpg', 400, 300))
            ->assertRedirect();

        $madrasah = $madrasah->fresh();
        $this->assertSame(400, $madrasah->cover_image_width);
        $this->assertSame(300, $madrasah->cover_image_height);
    }

    public function test_replacing_a_cover_deletes_the_old_file(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->uploadCover($madrasah, UploadedFile::fake()->image('one.jpg', 800, 600));
        $oldPath = $madrasah->fresh()->cover_image_path;
        $this->assertTrue(Storage::disk('public')->exists($oldPath));

        $this->uploadCover($madrasah, UploadedFile::fake()->image('two.jpg', 800, 600));
        $newPath = $madrasah->fresh()->cover_image_path;

        $this->assertNotSame($oldPath, $newPath);
        $this->assertFalse(Storage::disk('public')->exists($oldPath));
        $this->assertTrue(Storage::disk('public')->exists($newPath));
    }

    public function test_remove_cover_deletes_file_and_nulls_fields(): void
    {
        $madrasah = $this->makeMadrasah();
        $this->uploadCover($madrasah, UploadedFile::fake()->image('cover.jpg', 800, 600));
        $path = $madrasah->fresh()->cover_image_path;

        $this->actingAs($this->admin())
            ->delete(route('admin.madrasahs.cover.destroy', $madrasah))
            ->assertRedirect();

        $madrasah = $madrasah->fresh();
        $this->assertNull($madrasah->cover_image_path);
        $this->assertNull($madrasah->cover_image_width);
        $this->assertNull($madrasah->cover_image_height);
        $this->assertFalse(Storage::disk('public')->exists($path));
    }

    // --- Display ---

    public function test_cover_shows_on_profile_but_not_on_listing(): void
    {
        // Listing cards show the madrasah's LOGO only — never the cover
        // photo (Moin, 10 Dec 2026). The cover still shows on the profile.
        $madrasah = $this->makeMadrasah();
        $this->uploadCover($madrasah, UploadedFile::fake()->image('cover.jpg', 800, 600));
        $path = $madrasah->fresh()->cover_image_path;

        $this->get(route('madrasahs.show', $madrasah->slug))
            ->assertOk()
            ->assertSee($path)
            // The profile cover is the above-the-fold LCP image: eager
            // with fetchpriority="high", never lazy-loaded.
            ->assertDontSee('loading="lazy"', false)
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('property="og:image" content="http://localhost/storage/' . $path . '"', false);

        $this->get(route('madrasahs.index'))
            ->assertOk()
            ->assertDontSee($path)
            // No logo on this madrasah → the default icon shows instead.
            ->assertSee('data-logo-fallback', false);
    }

    public function test_cover_url_is_relative_so_app_url_cannot_break_images(): void
    {
        // Moin, 11 Dec 2026 — "upload korar por image dekha jayna":
        // the old absolute URL was built from APP_URL, so a wrong
        // APP_URL in .env broke every cover/logo image while the
        // pages themselves loaded fine. The <img> URL must be
        // host-independent; only OG keeps an absolute URL.
        $madrasah = $this->makeMadrasah();
        $this->uploadCover($madrasah, UploadedFile::fake()->image('cover.jpg', 800, 600));
        $path = $madrasah->fresh()->cover_image_path;

        $this->assertSame('/storage/'.$path, $madrasah->fresh()->coverImageUrl());

        $this->get(route('madrasahs.show', $madrasah->slug))
            ->assertOk()
            ->assertSee('src="/storage/'.$path.'"', false)
            ->assertSee('property="og:image" content="http://localhost/storage/'.$path.'"', false);
    }

    public function test_nothing_shows_when_there_is_no_cover(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->get(route('madrasahs.show', $madrasah->slug))
            ->assertOk()
            ->assertDontSee('storage/covers')
            ->assertSee('images/logo-lockup.webp');

        $this->get(route('madrasahs.index'))
            ->assertOk()
            ->assertDontSee('storage/covers');
    }

    // --- Logging ---

    public function test_cover_upload_and_removal_are_logged(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->uploadCover($madrasah, UploadedFile::fake()->image('cover.jpg', 800, 600));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'madrasah.cover.upload',
            'subject_type' => Madrasah::class,
            'subject_id' => $madrasah->id,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.madrasahs.cover.destroy', $madrasah));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'madrasah.cover.remove',
            'subject_type' => Madrasah::class,
            'subject_id' => $madrasah->id,
        ]);
    }
}
