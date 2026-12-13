<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\LinkCheck;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\Notice;
use App\Models\Review;
use App\Models\Submission;
use App\Support\AdminLog;
use App\Support\Notify;
use App\Support\SubmissionReview;
use Illuminate\Http\Request;

/**
 * Admin (Phase 2). Every route lives behind `auth` + `admin` middleware
 * (see routes/web.php). The admin verifies everything before it is
 * published — nothing submitted by the public goes live on its own.
 */
class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'totalMadrasahs' => Madrasah::count(),
            'verifiedMadrasahs' => Madrasah::where('verified', true)->count(),
            'unverifiedMadrasahs' => Madrasah::where('verified', false)->orderByDesc('created_at')->limit(10)->get(),
            'pendingJobs' => Job::where('status', 'pending')->with('madrasah')->orderByDesc('created_at')->limit(10)->get(),
            'approvedJobs' => Job::where('status', 'approved')->count(),
            // Dashboard redesign: the "total job postings" stat card
            // needs every posting (pending + approved + rejected).
            'totalJobs' => Job::count(),
            'flaggedMadrasahs' => Madrasah::whereNotNull('data_notes')->orderByDesc('created_at')->limit(10)->get(),
            'pendingSubmissions' => Submission::pending()->with(['district', 'madrasah'])
                ->orderByDesc('created_at')->limit(10)->get(),
            'pendingApplications' => JobApplication::with('job.madrasah')
                ->where('status', 'pending')->orderByDesc('created_at')->limit(10)->get(),
            'pendingReviews' => Review::pending()->with('madrasah')
                ->orderByDesc('created_at')->limit(10)->get(),
            'notices' => Notice::with('madrasah')->orderByDesc('created_at')->limit(10)->get(),
            // Phase 3 analytics — simple counts, no JS chart library.
            'byType' => Madrasah::selectRaw('type, count(*) as total')
                ->groupBy('type')->orderByDesc('total')->pluck('total', 'type'),
            'byDivision' => Division::withCount('madrasahs')->orderByDesc('madrasahs_count')->get(),
            // Admin dashboard redesign: district distribution (top 8)
            // and monthly registrations for the last 6 months. ONE
            // query fetches the recent created_at values; the monthly
            // grouping is done in PHP (not DATE_FORMAT) so it works
            // on MySQL and SQLite alike.
            'byDistrict' => \App\Models\District::withCount('madrasahs')
                ->orderByDesc('madrasahs_count')->limit(8)->get(),
            'monthlyTrend' => (function () {
                $counts = Madrasah::where('created_at', '>=', now()->subMonths(5)->startOfMonth())
                    ->select('created_at')->get()
                    ->groupBy(fn (Madrasah $m) => $m->created_at->format('Y-m'))
                    ->map(fn ($group) => $group->count());

                return collect(range(5, 0))->map(function ($monthsAgo) use ($counts) {
                    $month = now()->subMonths($monthsAgo);

                    return [
                        'label' => $month->locale(app()->getLocale())->translatedFormat('M Y'),
                        'total' => $counts[$month->format('Y-m')] ?? 0,
                    ];
                });
            })(),
            'pendingNewCount' => Submission::pending()->where('kind', 'new_madrasah')->count(),
            'pendingClaimsCount' => Submission::pending()->where('kind', 'claim')->count(),
            'pendingJobsCount' => Job::where('status', 'pending')->count(),
            // Headings must show TRUE totals: the preview collections
            // above are capped at 10, so their ->count() would lie.
            'pendingApplicationsCount' => JobApplication::where('status', 'pending')->count(),
            'pendingSubmissionsCount' => Submission::pending()->count(),
            'pendingReviewsCount' => Review::pending()->count(),
            'unverifiedMadrasahsCount' => Madrasah::where('verified', false)->count(),
            'flaggedMadrasahsCount' => Madrasah::whereNotNull('data_notes')->count(),
            'brokenLinksCount' => LinkCheck::whereIn('status', ['broken', 'unreachable'])->count(),
            'recentActivity' => ActivityLog::with('user')->orderByDesc('created_at')->limit(10)->get(),
            // Premium listings (advertising) — pending payment reviews.
            'pendingPremiumRequestsCount' => \App\Models\PremiumRequest::pending()->count(),
            // Phase 2 portal — pending representative work.
            'pendingUpdateRequestsCount' => \App\Models\MadrasahUpdateRequest::pending()->count(),
            'pendingCoverRequestsCount' => \App\Models\CoverRequest::pending()->count(),
            'pendingVerificationRequestsCount' => \App\Models\VerificationRequest::pending()->count(),
            'draftNoticesCount' => Notice::where('status', 'draft')->count(),
        ]);
    }

    /**
     * All madrasahs — searchable, filterable, sortable admin table.
     * Edit/delete live on the row actions (MadrasahManagementController);
     * verification and detail actions live on the madrasah detail page.
     */
    public function madrasahs(Request $request)
    {
        $query = Madrasah::with(['district', 'division', 'upazila'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(function ($q2) use ($term) {
                    $q2->where('name_bn', 'like', $term)->orWhere('name', 'like', $term);
                });
            })
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('division'), fn ($q) => $q->where('division_id', $request->input('division')))
            ->when($request->filled('district'), fn ($q) => $q->where('district_id', $request->input('district')))
            ->when($request->filled('upazila'), fn ($q) => $q->where('upazila_id', $request->input('upazila')))
            ->when($request->input('verified') === 'verified', fn ($q) => $q->where('verified', true))
            ->when($request->input('verified') === 'unverified', fn ($q) => $q->where('verified', false));

        // Sorting: newest / oldest by submission date, or by name.
        match ($request->input('sort', 'newest')) {
            'oldest' => $query->orderBy('created_at'),
            'name_asc' => $query->orderBy('name_bn'),
            'name_desc' => $query->orderByDesc('name_bn'),
            default => $query->orderByDesc('created_at'),
        };

        return view('admin.madrasahs.index', [
            'madrasahs' => $query->paginate(20)->withQueryString(),
            'divisions' => Division::orderBy('name_bn')->get(['id', 'name_bn', 'name_en']),
            'districts' => \App\Models\District::orderBy('name_bn')->get(['id', 'name_bn', 'name_en']),
            'upazilas' => \App\Models\Upazila::orderBy('name_bn')->get(['id', 'name_bn', 'name_en', 'district_id']),
            'filters' => $request->only(['q', 'type', 'division', 'district', 'upazila', 'verified', 'sort']),
        ]);
    }

    /** Approve a submission. New-madrasah: creates the madrasah UNVERIFIED
     *  (verified=false until the admin checks it separately). Claim:
     *  only marks the claim approved — the profile is never changed.
     *  The real work lives in SubmissionReview so bulk actions use the
     *  exact same code path. */
    public function approveSubmission(Request $request, Submission $submission)
    {
        if ($submission->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed'));
        }

        try {
            SubmissionReview::approve($submission, $request->user(), $request->input('admin_notes'));
        } catch (\RuntimeException $e) {
            // Duplicate guard: keep it pending and show the candidates.
            return back()->with('error', $e->getMessage());
        }

        // Claim approvals only promise a representative link when an
        // account actually exists to link: public claims are filed by
        // guests (user_id null), so approving one links nobody — the
        // admin must ask the claimant to register, then link them.
        // SubmissionReview::approve already ran above, so this checks
        // the post-approval state.
        if ($submission->kind === 'claim') {
            $linked = $submission->user_id && $submission->madrasah_id
                && MadrasahRepresentative::where('user_id', $submission->user_id)
                    ->where('madrasah_id', $submission->madrasah_id)->exists();
            $message = $linked
                ? __('ui.flash.claim_approved')
                : __('ui.flash.claim_approved_no_account');
        } else {
            $message = __('ui.flash.submission_approved_new');
        }

        return back()->with('success', $message);
    }

    public function rejectSubmission(Request $request, Submission $submission)
    {
        $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]);

        if ($submission->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed'));
        }

        SubmissionReview::reject($submission, $request->user(), $request->input('admin_notes'));

        return back()->with('success', __('ui.flash.submission_rejected'));
    }

    /** Delete a rejected submission — only rejected ones can be removed (the record of a pending or approved submission must stay). */
    public function destroySubmission(Submission $submission)
    {
        if ($submission->status !== 'rejected') {
            abort(403);
        }

        $name = $submission->name_bn ?? $submission->name;
        $submission->delete();
        AdminLog::record('submission.delete', null, 'বাতিল জমা মুছে ফেলা হয়েছে: '.$name);

        return back()->with('success', __('ui.flash.submission_deleted'));
    }

    /** Mark a madrasah verified (after the admin has checked the facts). */
    public function verifyMadrasah(Madrasah $madrasah)
    {
        if ($madrasah->verified) {
            return back()->with('error', __('ui.flash.already_reviewed'));
        }

        $madrasah->update([
            'verified' => true,
            'last_verified_at' => now(),
        ]);
        AdminLog::verifyHistory($madrasah, 'verified');
        AdminLog::record('madrasah.verify', $madrasah, 'যাচাই করা হয়েছে: '.($madrasah->name_bn ?? $madrasah->name));

        // Phase 2: verifying resolves any pending verification request
        // from the madrasah's representative — each requester hears
        // the decision (in-app + email).
        $pendingRequests = $madrasah->verificationRequests()->pending()->get();
        $madrasah->verificationRequests()->pending()->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);
        foreach ($pendingRequests as $pendingRequest) {
            Notify::verificationRequestDecided($pendingRequest->fresh());
        }

        return back()->with('success', __('ui.flash.madrasah_verified'));
    }

    public function approveJob(Job $job)
    {
        if ($job->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed'));
        }

        $job->update(['status' => 'approved']);
        AdminLog::record('job.approve', $job, 'চাকরির বিজ্ঞপ্তি প্রকাশিত হয়েছে: '.$job->title);
        Notify::jobDecided($job->fresh());

        return back()->with('success', __('ui.flash.job_published'));
    }

    public function rejectJob(Request $request, Job $job)
    {
        $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]);

        if ($job->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed'));
        }

        $job->update([
            'status' => 'rejected',
            'admin_notes' => $request->input('admin_notes'),
        ]);
        AdminLog::record('job.reject', $job, 'চাকরির বিজ্ঞপ্তি বাতিল করা হয়েছে: '.$job->title);
        Notify::jobDecided($job->fresh());

        return back()->with('success', __('ui.flash.job_rejected'));
    }

    public function markApplicationReviewed(JobApplication $application)
    {
        if ($application->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed'));
        }

        $application->update(['status' => 'reviewed']);
        AdminLog::record('application.reviewed', $application, 'আবেদন পর্যালোচিত হিসেবে চিহ্নিত: '.$application->name);

        return back()->with('success', __('ui.flash.application_reviewed'));
    }

    /**
     * Reviews (Phase 3). Approving publishes the review on the profile;
     * rejecting hides it forever. Pending reviews are never public.
     */
    public function approveReview(Review $review)
    {
        if ($review->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed_review'));
        }

        $review->update(['status' => 'approved']);
        AdminLog::record('review.approve', $review, 'রিভিউ প্রকাশিত হয়েছে: '.($review->madrasah->name_bn ?? $review->madrasah->name));

        return back()->with('success', __('ui.flash.review_published'));
    }

    public function rejectReview(Review $review)
    {
        if ($review->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed_review'));
        }

        $review->update(['status' => 'rejected']);
        AdminLog::record('review.reject', $review, 'রিভিউ বাতিল করা হয়েছে: '.($review->madrasah->name_bn ?? $review->madrasah->name));

        return back()->with('success', __('ui.flash.review_rejected'));
    }

}
