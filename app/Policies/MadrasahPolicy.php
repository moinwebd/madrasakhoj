<?php

namespace App\Policies;

use App\Models\Madrasah;
use App\Models\User;

/**
 * Who may manage a madrasah (Phase 2 portal):
 * - the admin may manage every madrasah;
 * - an approved representative may manage ONLY their own madrasah.
 * Everyone else (guests, plain users, representatives of another
 * madrasah) is denied. Management here means update requests, cover
 * requests, notices and verification requests — all of which still
 * need admin approval before anything goes public.
 */
class MadrasahPolicy
{
    public function manage(User $user, Madrasah $madrasah): bool
    {
        if ($user->is_admin) {
            return true;
        }

        return $madrasah->approvedRepresentatives()
            ->where('user_id', $user->id)
            ->exists();
    }
}
