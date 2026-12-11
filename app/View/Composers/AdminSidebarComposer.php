<?php

namespace App\View\Composers;

use App\Models\CoverRequest;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\LinkCheck;
use App\Models\Madrasah;
use App\Models\MadrasahUpdateRequest;
use App\Models\Message;
use App\Models\Notice;
use App\Models\PremiumRequest;
use App\Models\Report;
use App\Models\Review;
use App\Models\Submission;
use App\Models\VerificationRequest;
use Illuminate\View\View;

/**
 * Live pending counts for the admin sidebar badges. All values come
 * from the database — nothing is hardcoded. Only runs for the admin
 * layout, so public pages pay nothing for it.
 */
class AdminSidebarComposer
{
    public function compose(View $view): void
    {
        $view->with('adminNavCounts', [
            'submissions' => Submission::pending()->where('kind', 'new_madrasah')->count(),
            'claims' => Submission::pending()->where('kind', 'claim')->count(),
            'reports' => Report::pending()->count(),
            'updateRequests' => MadrasahUpdateRequest::pending()->count(),
            'coverRequests' => CoverRequest::pending()->count(),
            'verificationRequests' => VerificationRequest::pending()->count(),
            'unverified' => Madrasah::where('verified', false)->count(),
            'premiumRequests' => PremiumRequest::pending()->count(),
            'brokenLinks' => LinkCheck::whereIn('status', ['broken', 'unreachable'])->count(),
            'pendingJobs' => Job::where('status', 'pending')->count(),
            'pendingApplications' => JobApplication::where('status', 'pending')->count(),
            'pendingReviews' => Review::pending()->count(),
            'draftNotices' => Notice::where('status', 'draft')->count(),
            // Reps' chat messages the admin has not opened yet.
            'chatUnread' => Message::unread()->fromReps()->count(),
        ]);
    }
}
