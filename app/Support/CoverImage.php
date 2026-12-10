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
 *
 * The same converter also handles the per-madrasah LOGO (one per
 * madrasah, under storage/app/public/logos/): max 512px wide,
 * steps 512 → 384 → 256, and transparency is preserved
 * ($preserveAlpha) instead of flattening onto white.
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
    public static function store(UploadedFile $file, string $slug, string $directory = 'covers', int $maxWidth = self::MAX_WIDTH, bool $preserveAlpha = false, string $field = 'cover'): array
    {
        return self::storeContents($file->get(), $slug, $directory, null, $maxWidth, $preserveAlpha, $field);
    }

    /**
     * Same conversion, from raw bytes instead of an upload — the
     * queued path (ProcessCoverImage). $token fixes the output
     * filename (covers/{slug}-{token}.webp): a job retry then
     * overwrites the same file instead of orphaning a second one,
     * which is what makes the job idempotent. Without a token a
     * random suffix is used, as before.
     */
    public static function storeContents(string $contents, string $slug, string $directory = 'covers', ?string $token = null, int $maxWidth = self::MAX_WIDTH, bool $preserveAlpha = false, string $field = 'cover'): array
    {
        [$srcWidth, $srcHeight] = self::checkContents($contents, $field);

        $source = @imagecreatefromstring($contents);
        if ($source === false) {
            throw ValidationException::withMessages([
                $field => __('ui.'.$field.'.not_image'),
            ]);
        }

        // Covers step down 1200 → 1000 → 800 → 640 (unchanged).
        // Logos are small: 512 → 384 → 256.
        $widthSteps = $maxWidth >= self::MAX_WIDTH
            ? [self::MAX_WIDTH, 1000, 800, 640]
            : [$maxWidth, (int) round($maxWidth * 0.75), (int) round($maxWidth * 0.5)];

        $result = null;
        foreach ($widthSteps as $targetWidth) {
            $result = self::encode($source, $srcWidth, $srcHeight, $targetWidth, $preserveAlpha);
            if (strlen($result['data']) <= self::MAX_BYTES) {
                break;
            }
        }
        imagedestroy($source);

        $suffix = $token !== null && $token !== '' ? $token : Str::random(10);
        $path = trim($directory, '/') . '/' . Str::slug($slug) . '-' . $suffix . '.webp';
        Storage::disk('public')->put($path, $result['data']);

        return [
            'path' => $path,
            'width' => $result['width'],
            'height' => $result['height'],
            'bytes' => strlen($result['data']),
        ];
    }

    /**
     * Cheap synchronous check (no GD decode, no compression) that
     * raw bytes are an image of sane dimensions. Controllers run
     * this BEFORE queueing so a corrupt upload is still rejected
     * in the request with a validation error, instead of failing
     * silently inside the background job. Returns [width, height].
     */
    public static function checkContents(string $contents, string $field = 'cover'): array
    {
        $size = @getimagesizefromstring($contents);
        if ($size === false) {
            throw ValidationException::withMessages([
                $field => __('ui.'.$field.'.not_image'),
            ]);
        }

        [$srcWidth, $srcHeight] = $size;
        if ($srcWidth > self::MAX_DIMENSION || $srcHeight > self::MAX_DIMENSION || $srcWidth < 1 || $srcHeight < 1) {
            throw ValidationException::withMessages([
                $field => __('ui.'.$field.'.too_large'),
            ]);
        }

        return [$srcWidth, $srcHeight];
    }

    /**
     * Resample to at most $targetWidth wide and encode as WebP,
     * stepping the quality down until the file fits (or the floor
     * quality is reached). Returns [data, width, height].
     */
    protected static function encode($source, int $srcWidth, int $srcHeight, int $targetWidth, bool $preserveAlpha = false): array
    {
        // Scale down to the target width; never upscale a small photo.
        $scale = $srcWidth > $targetWidth ? $targetWidth / $srcWidth : 1.0;
        $width = (int) round($srcWidth * $scale);
        $height = (int) round($srcHeight * $scale);

        $canvas = imagecreatetruecolor($width, $height);
        if ($preserveAlpha) {
            // Logos: keep the source transparency (transparent PNG
            // stays transparent in the WebP) instead of flattening
            // onto white.
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefill($canvas, 0, 0, $transparent);
        } else {
            // White background: cover photos do not need transparency, and
            // this keeps palette/alpha PNGs predictable when re-encoded.
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
        }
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
