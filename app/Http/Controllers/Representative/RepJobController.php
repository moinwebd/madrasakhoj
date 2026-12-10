<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Job;
use App\Models\Madrasah;
use App\Support\AdminLog;
use App\Support\HtmlSanitizer;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Jobs from a representative (Moin, 10 Dec 2026). A rep may only
 * touch jobs of THEIR OWN madrasah, and a job is saved as PENDING —
 * it never goes public until the admin approves it with the existing
 * admin job approve/reject flow. Editing an APPROVED (published)
 * job sends it back to pending for re-approval.
 */
class RepJobController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    /** Job circulars list page (dashboard redesign). */
    public function index(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        return view('representatives.jobs.index', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'jobs' => $madrasah->jobs()->orderByDesc('created_at')->paginate(10),
        ]);
    }

    public function create(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        return view('representatives.jobs.create', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'job' => null,
        ]);
    }

    public function store(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $validated = $this->validateJob($request, $madrasah);

        $job = Job::create([
            'title' => $validated['title'],
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'type' => $validated['type'] ?? null,
            'category' => $validated['category'] ?? null,
            'description' => $validated['description'] ?? null,
            'qualification' => $validated['qualification'] ?? null,
            'gender_requirement' => $validated['gender_requirement'] ?? null,
            'vacancies' => $validated['vacancies'] ?? null,
            'salary_min' => $validated['salary_min'] ?? null,
            'salary_max' => $validated['salary_max'] ?? null,
            'deadline' => $validated['deadline'] ?? null,
            'contact' => $validated['contact'] ?? null,
            // Always pending: only the admin publishes a job.
            'status' => 'pending',
            'created_by' => $request->user()->id,
        ]);

        AdminLog::record('rep.job.create', $job, 'প্রতিনিধি চাকরির বিজ্ঞপ্তি জমা দিয়েছেন: '.$job->title, $request->user());
        Notify::newJob($job);

        return redirect()->route('rep.jobs.index', $madrasah)
            ->with('success', __('ui.flash.job_submitted'));
    }

    public function edit(Request $request, Madrasah $madrasah, Job $job)
    {
        $this->representativeMadrasah($request, $madrasah);
        $this->ownJob($madrasah, $job);

        return view('representatives.jobs.create', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'job' => $job,
        ]);
    }

    public function update(Request $request, Madrasah $madrasah, Job $job)
    {
        $this->representativeMadrasah($request, $madrasah);
        $this->ownJob($madrasah, $job);

        $validated = $this->validateJob($request, $madrasah);
        $wasApproved = $job->status === 'approved';
        $wasRejected = $job->status === 'rejected';
        $needsReapproval = $wasApproved || $wasRejected;

        $job->update([
            'title' => $validated['title'],
            'type' => $validated['type'] ?? null,
            'category' => $validated['category'] ?? null,
            'description' => $validated['description'] ?? null,
            'qualification' => $validated['qualification'] ?? null,
            'gender_requirement' => $validated['gender_requirement'] ?? null,
            'vacancies' => $validated['vacancies'] ?? null,
            'salary_min' => $validated['salary_min'] ?? null,
            'salary_max' => $validated['salary_max'] ?? null,
            'deadline' => $validated['deadline'] ?? null,
            'contact' => $validated['contact'] ?? null,
            // A published OR rejected job goes back to pending: the
            // admin must re-approve the changed text before it shows
            // again. Otherwise a rejected job could never be fixed
            // and resubmitted.
            'status' => $needsReapproval ? 'pending' : $job->status,
        ]);

        AdminLog::record('rep.job.update', $job, 'প্রতিনিধি চাকরির বিজ্ঞপ্তি হালনাগাদ করেছেন: '.$job->title, $request->user());

        if ($needsReapproval) {
            // Re-approval needed — tell the admins, like a new job.
            Notify::newJob($job->fresh());
        }

        return redirect()->route('rep.jobs.index', $madrasah)
            ->with('success', __($needsReapproval ? 'ui.flash.job_updated_pending' : 'ui.flash.job_updated'));
    }

    public function destroy(Request $request, Madrasah $madrasah, Job $job)
    {
        $this->representativeMadrasah($request, $madrasah);
        $this->ownJob($madrasah, $job);

        $title = $job->title;
        $job->delete();

        AdminLog::record('rep.job.delete', $job, 'প্রতিনিধি চাকরির বিজ্ঞপ্তি মুছেছেন: '.$title, $request->user());

        return redirect()->route('rep.jobs.index', $madrasah)
            ->with('success', __('ui.flash.job_deleted'));
    }

    /** The job must belong to the madrasah this rep manages. */
    protected function ownJob(Madrasah $madrasah, Job $job): void
    {
        if ($job->madrasah_id !== $madrasah->id) {
            abort(403, 'এই বিজ্ঞপ্তিটি আপনার মাদ্রাসার নয়।');
        }
    }

    /** Same rules for creating and editing a job. */
    protected function validateJob(Request $request, Madrasah $madrasah): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
            // The category must be one of the titles offered for THIS
            // madrasah's type (Qawmi titles for Qawmi, Alia titles for
            // Alia, common ones for all) — or left empty.
            'category' => ['nullable', 'string', Rule::in(Job::categoriesForType($madrasah->type))],
            // The description comes from the rich-text editor as HTML:
            // the 10000 limit leaves room for formatting markup around
            // the same ~5000 characters of text, and the sanitizer
            // below strips everything outside the allowlist before
            // the value is saved (store + update share this method).
            'description' => ['nullable', 'string', 'max:10000'],
            'qualification' => ['nullable', 'string', 'max:500'],
            'gender_requirement' => ['nullable', 'string', Rule::in(Job::GENDER_REQUIREMENTS)],
            'vacancies' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'salary_min' => ['nullable', 'string', 'max:100'],
            'salary_max' => ['nullable', 'string', 'max:100'],
            'deadline' => ['nullable', 'date', 'after_or_equal:today'],
            'contact' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['description'] = HtmlSanitizer::sanitize($validated['description'] ?? null) ?: null;

        return $validated;
    }
}
