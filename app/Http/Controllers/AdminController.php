<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Madrasah;
use App\Models\Notice;
use App\Models\Review;
use App\Models\Submission;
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
        ]);
    }

    /** Approve a submission. New-madrasah: creates the madrasah UNVERIFIED
     *  (verified=false until the admin checks it separately). Claim:
     *  only marks the claim approved — the profile is never changed. */
    public function approveSubmission(Request $request, Submission $submission)
    {
        if ($submission->status !== 'pending') {
            return back()->with('error', 'এই জমাটি ইতিমধ্যে পর্যালোচনা করা হয়েছে।');
        }

        $madrasah = null;
        if ($submission->kind === 'new_madrasah') {
            $madrasah = $this->createMadrasahFromSubmission($submission);
        }

        $submission->update([
            'status' => 'approved',
            'admin_notes' => $request->input('admin_notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $message = $submission->kind === 'new_madrasah'
            ? 'অনুমোদন করা হয়েছে — মাদ্রাসাটি তৈরি হয়েছে, তবে এখনো যাচাই করা হয়নি। আলাদাভাবে যাচাই করুন।'
            : 'দাবিটি অনুমোদন করা হয়েছে। প্রোফাইলে কোনো পরিবর্তন করা হয়নি — মালিকানা যাচাই করে আলাদাভাবে ঠিক করতে হবে।';

        return back()->with('success', $message);
    }

    public function rejectSubmission(Request $request, Submission $submission)
    {
        $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]);

        if ($submission->status !== 'pending') {
            return back()->with('error', 'এই জমাটি ইতিমধ্যে পর্যালোচনা করা হয়েছে।');
        }

        $submission->update([
            'status' => 'rejected',
            'admin_notes' => $request->input('admin_notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'জমাটি বাতিল করা হয়েছে।');
    }

    /** Mark a madrasah verified (after the admin has checked the facts). */
    public function verifyMadrasah(Madrasah $madrasah)
    {
        $madrasah->update([
            'verified' => true,
            'last_verified_at' => now(),
        ]);

        return back()->with('success', 'মাদ্রাসাটি যাচাই করা হয়েছে এবং এখন প্রকাশিত।');
    }

    public function approveJob(Job $job)
    {
        $job->update(['status' => 'approved']);

        return back()->with('success', 'চাকরির বিজ্ঞপ্তিটি প্রকাশিত হয়েছে।');
    }

    public function rejectJob(Job $job)
    {
        $job->update(['status' => 'rejected']);

        return back()->with('success', 'চাকরির বিজ্ঞপ্তিটি বাতিল করা হয়েছে।');
    }

    public function markApplicationReviewed(JobApplication $application)
    {
        $application->update(['status' => 'reviewed']);

        return back()->with('success', 'আবেদনটি পর্যালোচিত হিসেবে চিহ্নিত করা হয়েছে।');
    }

    /**
     * Reviews (Phase 3). Approving publishes the review on the profile;
     * rejecting hides it forever. Pending reviews are never public.
     */
    public function approveReview(Review $review)
    {
        if ($review->status !== 'pending') {
            return back()->with('error', 'এই রিভিউটি ইতিমধ্যে পর্যালোচনা করা হয়েছে।');
        }

        $review->update(['status' => 'approved']);

        return back()->with('success', 'রিভিউটি প্রকাশিত হয়েছে।');
    }

    public function rejectReview(Review $review)
    {
        if ($review->status !== 'pending') {
            return back()->with('error', 'এই রিভিউটি ইতিমধ্যে পর্যালোচনা করা হয়েছে।');
        }

        $review->update(['status' => 'rejected']);

        return back()->with('success', 'রিভিউটি বাতিল করা হয়েছে।');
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
