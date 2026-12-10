<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\LinkCheck;
use App\Models\Madrasah;
use App\Models\Notice;
use App\Models\Review;
use App\Models\Submission;
use App\Support\AdminLog;
use App\Support\Duplicates;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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
            'unverifiedMadrasahs' => Madrasah::where('verified', false)->get(),
            'pendingJobs' => Job::where('status', 'pending')->with('madrasah')->get(),
            'approvedJobs' => Job::where('status', 'approved')->count(),
            'flaggedMadrasahs' => Madrasah::whereNotNull('data_notes')->get(),
            'pendingSubmissions' => Submission::pending()->with(['district', 'madrasah'])
                ->orderByDesc('created_at')->get(),
            'pendingApplications' => JobApplication::with('job.madrasah')
                ->where('status', 'pending')->orderByDesc('created_at')->get(),
            'pendingReviews' => Review::pending()->with('madrasah')
                ->orderByDesc('created_at')->get(),
            'notices' => Notice::with('madrasah')->orderByDesc('created_at')->get(),
            // Phase 3 analytics — simple counts, no JS chart library.
            'byType' => Madrasah::selectRaw('type, count(*) as total')
                ->groupBy('type')->orderByDesc('total')->pluck('total', 'type'),
            'byDivision' => Division::withCount('madrasahs')->orderByDesc('madrasahs_count')->get(),
            // Admin dashboard redesign: district distribution (top 8)
            // and monthly registrations for the last 6 months. The
            // monthly grouping is done in PHP (not DATE_FORMAT) so it
            // works on MySQL and SQLite alike.
            'byDistrict' => \App\Models\District::withCount('madrasahs')
                ->orderByDesc('madrasahs_count')->limit(8)->get(),
            'monthlyTrend' => collect(range(5, 0))->map(function ($monthsAgo) {
                $month = now()->subMonths($monthsAgo);

                return [
                    'label' => $month->locale(app()->getLocale())->translatedFormat('M Y'),
                    'total' => Madrasah::whereYear('created_at', $month->year)
                        ->whereMonth('created_at', $month->month)->count(),
                ];
            }),
            'pendingNewCount' => Submission::pending()->where('kind', 'new_madrasah')->count(),
            'pendingClaimsCount' => Submission::pending()->where('kind', 'claim')->count(),
            'pendingJobsCount' => Job::where('status', 'pending')->count(),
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
     * All madrasahs — searchable, filterable admin table (read-only
     * list; verification and detail actions live on the madrasah
     * detail page). No edit/delete routes exist, so none are offered.
     */
    public function madrasahs(Request $request)
    {
        $query = Madrasah::with(['district', 'division'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(function ($q2) use ($term) {
                    $q2->where('name_bn', 'like', $term)->orWhere('name', 'like', $term);
                });
            })
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('district'), fn ($q) => $q->where('district_id', $request->input('district')))
            ->when($request->input('verified') === 'verified', fn ($q) => $q->where('verified', true))
            ->when($request->input('verified') === 'unverified', fn ($q) => $q->where('verified', false))
            ->orderByDesc('updated_at');

        return view('admin.madrasahs.index', [
            'madrasahs' => $query->paginate(20)->withQueryString(),
            'districts' => \App\Models\District::orderBy('name_bn')->get(['id', 'name_bn', 'name_en']),
            'filters' => $request->only(['q', 'type', 'district', 'verified']),
        ]);
    }

    /** Approve a submission. New-madrasah: creates the madrasah UNVERIFIED
     *  (verified=false until the admin checks it separately). Claim:
     *  only marks the claim approved — the profile is never changed. */
    public function approveSubmission(Request $request, Submission $submission)
    {
        if ($submission->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed'));
        }

        $madrasah = null;
        if ($submission->kind === 'new_madrasah') {
            // Phase 3: never silently create a duplicate — if this
            // submission matches an existing madrasah, keep it pending
            // and show the candidates to the admin.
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
                return back()->with('error', __('ui.flash.duplicate_blocked', ['names' => $names]));
            }
            $madrasah = $this->createMadrasahFromSubmission($submission);
            AdminLog::verifyHistory($madrasah, 'created', 'জমা থেকে তৈরি');
        }

        $submission->update([
            'status' => 'approved',
            'admin_notes' => $request->input('admin_notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        AdminLog::record('submission.approve', $submission, 'জমা অনুমোদন করা হয়েছে ('.$submission->kindLabel().')');

        $message = $submission->kind === 'new_madrasah'
            ? __('ui.flash.submission_approved_new')
            : __('ui.flash.claim_approved');

        return back()->with('success', $message);
    }

    public function rejectSubmission(Request $request, Submission $submission)
    {
        $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]);

        if ($submission->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed'));
        }

        $submission->update([
            'status' => 'rejected',
            'admin_notes' => $request->input('admin_notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        AdminLog::record('submission.reject', $submission, 'জমা বাতিল করা হয়েছে ('.$submission->kindLabel().')');

        return back()->with('success', __('ui.flash.submission_rejected'));
    }

    /** Mark a madrasah verified (after the admin has checked the facts). */
    public function verifyMadrasah(Madrasah $madrasah)
    {
        $madrasah->update([
            'verified' => true,
            'last_verified_at' => now(),
        ]);
        AdminLog::verifyHistory($madrasah, 'verified');
        AdminLog::record('madrasah.verify', $madrasah, 'যাচাই করা হয়েছে: '.($madrasah->name_bn ?? $madrasah->name));

        // Phase 2: verifying resolves any pending verification request
        // from the madrasah's representative.
        $madrasah->verificationRequests()->pending()->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', __('ui.flash.madrasah_verified'));
    }

    public function approveJob(Job $job)
    {
        $job->update(['status' => 'approved']);
        AdminLog::record('job.approve', $job, 'চাকরির বিজ্ঞপ্তি প্রকাশিত হয়েছে: '.$job->title);
        Notify::jobDecided($job->fresh());

        return back()->with('success', __('ui.flash.job_published'));
    }

    public function rejectJob(Job $job)
    {
        $job->update(['status' => 'rejected']);
        AdminLog::record('job.reject', $job, 'চাকরির বিজ্ঞপ্তি বাতিল করা হয়েছে: '.$job->title);
        Notify::jobDecided($job->fresh());

        return back()->with('success', __('ui.flash.job_rejected'));
    }

    public function markApplicationReviewed(JobApplication $application)
    {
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

    /**
     * Build a Madrasah from an approved submission. Verified stays false;
     * the source is recorded and the founding year is only copied when the
     * submitter gave one (never invented).
     */
    protected function createMadrasahFromSubmission(Submission $submission): Madrasah
    {
        $slug = Str::slug($submission->name ?: $submission->name_bn ?: 'madrasah');
        if ($slug === '') {
            $slug = 'madrasah-' . $submission->id;
        }
        $base = $slug;
        $i = 2;
        while (Madrasah::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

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
            'division_id' => $district?->division_id,
            'phone' => $submission->phone,
            'email' => $submission->email,
            'website' => $submission->website,
            'founded_year' => $submission->founded_year,
            'muhtamim' => $submission->muhtamim,
            'description' => $submission->description,
            'verified' => false,
            'source' => 'user-submission',
            'data_notes' => 'জমা থেকে তৈরি — যাচাই বাকি।',
        ]);
    }
}
