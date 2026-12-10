<?php

namespace App\Jobs;

use App\Models\CoverRequest;
use App\Models\Madrasah;
use App\Support\CoverImage;
use App\Support\Notify;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

/**
 * Cover-image compression, in the background.
 *
 * The controller only validates + stashes the raw upload under
 * covers/tmp/{token} and dispatches this job, so the request
 * returns immediately. The job converts to WebP (max 1200px,
 * 200 KB or less), swaps it in, and deletes the temp file.
 *
 * Idempotent / retry-safe (tries 3, backoff 10s/60s):
 * - the output filename is derived from the temp token
 *   (covers/{slug}-{token}.webp), so a retry overwrites the same
 *   file instead of orphaning a second one;
 * - a missing temp file means "already processed" — return;
 * - pending mode uses firstOrCreate on the output path, and the
 *   admin notification fires only when the row is new.
 * - live mode applies only while the live image is still the one
 *   the job was dispatched against (oldPath) — a newer upload that
 *   already replaced it is never clobbered by an older job.
 *
 * Modes: 'live' (admin upload — replaces the live cover) and
 * 'pending' (rep upload — creates a pending CoverRequest; the
 * live cover never changes until the admin approves it).
 *
 * Kinds: 'cover' (the photo, covers/) and 'logo' (the madrasah
 * logo, logos/, max 512px, transparency preserved). Both kinds
 * share this one job, one request table and one admin review.
 */
class ProcessCoverImage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function backoff(): array
    {
        return [10, 60];
    }

    public function __construct(
        public int $madrasahId,
        public string $tempPath,
        public string $mode = 'live',
        public ?int $userId = null,
        public ?string $oldPath = null,
        public string $kind = 'cover',
    ) {}

    public function handle(): void
    {
        $disk = Storage::disk('public');

        // Temp file gone → already processed (or cleaned up). Safe to stop.
        if (! $disk->exists($this->tempPath)) {
            return;
        }

        $madrasah = Madrasah::find($this->madrasahId);
        if (! $madrasah) {
            $disk->delete($this->tempPath);

            return;
        }

        $contents = $disk->get($this->tempPath);
        $token = basename($this->tempPath);
        $base = $this->kind === 'logo' ? 'logos' : 'covers';
        $directory = $this->mode === 'pending' ? $base.'/pending' : $base;

        $cover = CoverImage::storeContents(
            $contents,
            $madrasah->slug,
            $directory,
            $token,
            $this->kind === 'logo' ? 512 : CoverImage::MAX_WIDTH,
            $this->kind === 'logo',
            $this->kind === 'logo' ? 'logo' : 'cover',
        );

        if ($this->mode === 'pending') {
            $created = CoverRequest::firstOrCreate(
                ['path' => $cover['path']],
                [
                    'madrasah_id' => $madrasah->id,
                    'user_id' => $this->userId,
                    'width' => $cover['width'],
                    'height' => $cover['height'],
                    'status' => 'pending',
                    'kind' => $this->kind,
                ],
            );

            // Notify the admin only once, when the request is new —
            // a retry after a crash must not send a duplicate.
            if ($created->wasRecentlyCreated) {
                Notify::newCoverRequest($madrasah, $this->kind);
            }
        } else {
            // Live mode: apply ONLY if the live image is still the
            // one this job was dispatched against. Two rapid uploads
            // can finish out of order — if a newer upload already
            // replaced the live image, this older job must not clobber
            // it. Skip applying and clean up the output + temp files.
            $livePath = $this->kind === 'logo'
                ? $madrasah->logo_image_path
                : $madrasah->cover_image_path;

            if ($livePath !== $this->oldPath) {
                // ...unless this output IS the live image already: a
                // retry after a successful apply re-creates the same
                // output path, and deleting it would remove the live
                // image. Leave it alone in that case.
                if ($cover['path'] !== $livePath) {
                    $disk->delete($cover['path']);
                }
            } else {
                if ($this->kind === 'logo') {
                    $madrasah->update([
                        'logo_image_path' => $cover['path'],
                        'logo_image_width' => $cover['width'],
                        'logo_image_height' => $cover['height'],
                    ]);
                } else {
                    $madrasah->update([
                        'cover_image_path' => $cover['path'],
                        'cover_image_width' => $cover['width'],
                        'cover_image_height' => $cover['height'],
                    ]);
                }

                // Deleting a missing file is a no-op, so a retry is safe.
                CoverImage::delete($this->oldPath);
            }
        }

        $disk->delete($this->tempPath);
    }
}
