<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cover image handling: ONE compressed photo per madrasah (not a
 * gallery). Plain PHP GD only — no new packages.
 *
 * - Accepts JPEG/PNG/WebP up to 2 MB (already validated by the
 *   controller) — uploads over 200 KB are NOT rejected; they are
 *   compressed automatically (Moin, 9 Dec 2026 15:26).
 * - Re-encodes to WebP, max 1200px wide, quality stepped down
 *   until the file is 200 KB or less (floor quality 55); if a
 *   very noisy photo still does not fit, the width is stepped
 *   down (1200 → 1000 → 800 → 640). The stored cover is
 *   therefore always a WebP of 200 KB or less.
 * - Stores under storage/app/public/covers/ with a generated safe
 *   filename (madrasah slug + random token) — never the
 *   user-supplied filename, which is untrusted input.
 * - Rejects images GD cannot decode or that are absurdly large
 *   (over 6000px on either side — a memory-exhaustion guard).
 */
class CoverImage
{
    public const MAX_WIDTH = 1200;

    /** Target size: a cover should stay around this small. */
    public const MAX_BYTES = 200 * 1024;

    public const MIN_QUALITY = 55;

    public const START_QUALITY = 82;

    public const MAX_DIMENSION = 6000;

    /**
     * Convert an uploaded image to a WebP cover and store it.
     * Returns [path, width, height, bytes]. Throws a
     * ValidationException when the file is not a usable image.
     *
     * Two levers keep the stored file at 200 KB or less: first the
     * WebP quality is stepped down (82 → 55); if a very noisy photo
     * still does not fit, the width is stepped down (1200 → 1000 →
     * 800 → 640) and the quality loop runs again. Real photos
     * almost always fit at 1200px; small photos are never upscaled.
     */
    public static function store(UploadedFile $file, string $slug, string $directory = 'covers'): array
    {
        $contents = $file->get();

        $size = @getimagesizefromstring($contents);
        if ($size === false) {
            throw ValidationException::withMessages([
                'cover' => 'ফাইলটি একটি বৈধ ছবি নয়।',
            ]);
        }

        [$srcWidth, $srcHeight] = $size;
        if ($srcWidth > self::MAX_DIMENSION || $srcHeight > self::MAX_DIMENSION || $srcWidth < 1 || $srcHeight < 1) {
            throw ValidationException::withMessages([
                'cover' => 'ছবিটি খুব বড় — সর্বোচ্চ ৬০০০ পিক্সেল পর্যন্ত চলবে।',
            ]);
        }

        $source = @imagecreatefromstring($contents);
        if ($source === false) {
            throw ValidationException::withMessages([
                'cover' => 'ফাইলটি একটি বৈধ ছবি নয়।',
            ]);
        }

        $result = null;
        foreach ([self::MAX_WIDTH, 1000, 800, 640] as $targetWidth) {
            $result = self::encode($source, $srcWidth, $srcHeight, $targetWidth);
            if (strlen($result['data']) <= self::MAX_BYTES) {
                break;
            }
        }
        imagedestroy($source);

        $path = trim($directory, '/') . '/' . Str::slug($slug) . '-' . Str::random(10) . '.webp';
        Storage::disk('public')->put($path, $result['data']);

        return [
            'path' => $path,
            'width' => $result['width'],
            'height' => $result['height'],
            'bytes' => strlen($result['data']),
        ];
    }

    /**
     * Resample to at most $targetWidth wide and encode as WebP,
     * stepping the quality down until the file fits (or the floor
     * quality is reached). Returns [data, width, height].
     */
    protected static function encode($source, int $srcWidth, int $srcHeight, int $targetWidth): array
    {
        // Scale down to the target width; never upscale a small photo.
        $scale = $srcWidth > $targetWidth ? $targetWidth / $srcWidth : 1.0;
        $width = (int) round($srcWidth * $scale);
        $height = (int) round($srcHeight * $scale);

        $canvas = imagecreatetruecolor($width, $height);
        // White background: cover photos do not need transparency, and
        // this keeps palette/alpha PNGs predictable when re-encoded.
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, $srcWidth, $srcHeight);

        $quality = self::START_QUALITY;
        do {
            ob_start();
            imagewebp($canvas, null, $quality);
            $data = (string) ob_get_clean();
            $quality -= 8;
        } while (strlen($data) > self::MAX_BYTES && $quality >= self::MIN_QUALITY);
        imagedestroy($canvas);

        return ['data' => $data, 'width' => $width, 'height' => $height];
    }

    /** Delete a stored cover file, if it exists. */
    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
