<?php

namespace App\Support;

use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Approve / reject a submission — the ONE code path used by the
 * single-item buttons and the bulk actions alike.
 *
 * - New madrasah: creates the Madrasah UNVERIFIED (verified=false
 *   until the admin checks it separately). Never silently creates a
 *   duplicate — a matching existing madrasah blocks approval.
 * - If the submission was registered by an account (user_id), the
 *   account is linked as the approved representative of the new
 *   madrasah (or of the claimed madrasah for a claim).
 * - Claim: only marks the claim approved — the profile itself is
 *   never changed.
 *
 * Runs inside a transaction so a half-approved submission cannot
 * happen. Returns the created madrasah (new-madrasah kind) or null.
 *
 * @throws \RuntimeException when a duplicate blocks approval.
 */
class SubmissionReview
{
    public static function approve(Submission $submission, User $admin, ?string $notes = null): ?Madrasah
    {
        return DB::transaction(function () use ($submission, $admin, $notes) {
            if ($submission->status !== 'pending') {
                return $submission->madrasah_id ? Madrasah::find($submission->madrasah_id) : null;
            }

            $madrasah = null;
            if ($submission->kind === 'new_madrasah') {
                $candidates = Duplicates::findForRow([
                    'name' => $submission->name,
                    'name_bn' => $submission->name_bn,
                    'district_id' => $submission->district_id,
                    'phone' => $submission->phone,
                ]);
                if ($candidates !== []) {
                    $names = collect($candidates)
                        ->map(fn ($c) => $c['madrasah']->name_bn ?? $c['madrasah']->name)
                        ->implode(', ');
                    throw new \RuntimeException(__('ui.flash.duplicate_blocked', ['names' => $names]));
                }

                $madrasah = self::createMadrasahFromSubmission($submission);
                AdminLog::verifyHistory($madrasah, 'created', 'জমা থেকে তৈরি');
            } elseif ($submission->kind === 'claim') {
                $madrasah = $submission->madrasah_id ? Madrasah::find($submission->madrasah_id) : null;
            }

            // Link the registering account as the approved representative.
            if ($submission->user_id && $madrasah) {
                MadrasahRepresentative::firstOrCreate(
                    ['user_id' => $submission->user_id, 'madrasah_id' => $madrasah->id],
                    ['status' => 'approved', 'approved_by' => $admin->id, 'approved_at' => now()]
                );
            }

            $submission->update([
                'status' => 'approved',
                'admin_notes' => $notes,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
            AdminLog::record('submission.approve', $submission, 'জমা অনুমোদন করা হয়েছে ('.$submission->kindLabel().')', $admin);
            Notify::submissionDecided($submission->fresh(), $madrasah);

            return $madrasah;
        });
    }

    public static function reject(Submission $submission, User $admin, ?string $notes = null): void
    {
        DB::transaction(function () use ($submission, $admin, $notes) {
            if ($submission->status !== 'pending') {
                return;
            }

            $submission->update([
                'status' => 'rejected',
                'admin_notes' => $notes,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
            AdminLog::record('submission.reject', $submission, 'জমা বাতিল করা হয়েছে ('.$submission->kindLabel().')', $admin);
            Notify::submissionDecided($submission->fresh());
        });
    }

    /**
     * Build a Madrasah from an approved submission. Verified stays false;
     * the source is recorded and the founding year is only copied when the
     * submitter gave one (never invented).
     */
    protected static function createMadrasahFromSubmission(Submission $submission): Madrasah
    {
        $slug = UniqueSlug::make(
            $submission->name ?: $submission->name_bn,
            'madrasah-'.$submission->id
        );

        $district = $submission->district;

        return Madrasah::create([
            'name' => $submission->name ?? $submission->name_bn,
            'name_bn' => $submission->name_bn,
            'slug' => $slug,
            'type' => $submission->type,
            'gender' => $submission->gender,
            'level' => $submission->level,
            'residential' => $submission->residential,
            'admission_open' => false,
            'address' => $submission->address,
            'district_id' => $submission->district_id,
            'upazila_id' => $submission->upazila_id,
            'union_id' => $submission->union_id,
            'village_id' => $submission->village_id,
            'division_id' => $district?->division_id,
            'phone' => $submission->phone,
            'email' => $submission->email,
            'website' => $submission->website,
            'founded_year' => $submission->founded_year,
            'muhtamim' => $submission->muhtamim,
            'description' => $submission->description,
            'board' => $submission->board,
            'verified' => false,
            'source' => 'user-submission',
            'data_notes' => 'জমা থেকে তৈরি — যাচাই বাকি।',
        ]);
    }
}
