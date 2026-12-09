<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Madrasah;
use App\Models\User;
use App\Models\VerificationHistory;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin audit trail (Phase 3). Two tables:
 * - activity_logs: every admin action (who did what, when).
 * - verification_histories: every verify / unverify / create / import
 *   on a madrasah, shown on the admin madrasah detail page.
 * Both are admin-only; no visitor data is stored here.
 */
class AdminLog
{
    public static function record(string $action, ?Model $subject = null, ?string $description = null, ?User $user = null): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $user?->id ?? auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'ip' => request()->ip(),
        ]);
    }

    public static function verifyHistory(Madrasah $madrasah, string $action, ?string $notes = null, ?User $user = null): VerificationHistory
    {
        return VerificationHistory::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $user?->id ?? auth()->id(),
            'action' => $action,
            'notes' => $notes,
        ]);
    }
}
