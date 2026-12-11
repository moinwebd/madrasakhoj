<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Division;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Upazila;
use App\Support\BanglishSearch;
use App\Support\Notify;
use Illuminate\Http\Request;

class JobController extends Controller
{
    /**
     * Jobs listing — only live jobs (admin-approved, deadline not
     * passed) are public. No fake jobs. Filters: text search, area
     * (division → district → upazila), category, salary-mentioned.
     * A child filter that does not belong to its parent is ignored
     * instead of returning an empty list.
     */
    public function index(Request $request)
    {
        $query = Job::live()->with(['madrasah', 'district']);

        if ($request->filled('q')) {
            // Banglish search — same shared helper as the madrasah
            // listing (tokens, variants, keywords, place names).
            BanglishSearch::applyToJobs($query, (string) $request->string('q'));
        }

        $selectedDivision = null;
        if ($request->filled('division')) {
            $selectedDivision = Division::where('slug', $request->string('division'))->first();
            if ($selectedDivision) {
                $query->whereHas('district', fn ($d) => $d->where('division_id', $selectedDivision->id));
            }
        }

        $selectedDistrict = null;
        // All districts render (the cascade JS filters them by
        // division); only the RESULT is narrowed server-side, and a
        // district outside the chosen division is ignored.
        $districts = District::orderBy('name_bn')->get();
        if ($request->filled('district')) {
            $candidate = District::where('slug', $request->string('district'))->first();
            // A district outside the chosen division is ignored (and
            // its upazila with it) — the parent "resets" the child.
            if ($candidate && ($selectedDivision === null || $candidate->division_id === $selectedDivision->id)) {
                $selectedDistrict = $candidate;
                $query->where('district_id', $selectedDistrict->id);
            }
        }

        $selectedUpazila = null;
        // All upazilas render with data-parent (district slug); the
        // cascade JS shows only the chosen district's.
        $upazilas = Upazila::orderBy('name_bn')->get();
        if ($request->filled('upazila')) {
            $upazila = Upazila::where('slug', $request->string('upazila'))->first();
            if ($upazila && ($selectedDistrict === null || $upazila->district_id === $selectedDistrict->id)) {
                $selectedUpazila = $upazila;
                $query->whereHas('madrasah', fn ($m) => $m->where('upazila_id', $upazila->id));
            }
        }

        // $request->string() returns a Stringable, which never matches
        // in a strict in_array — cast to a plain string first.
        if ($request->filled('category') && in_array((string) $request->string('category'), Job::CATEGORIES, true)) {
            $query->where('category', $request->string('category'));
        }

        if ($request->boolean('has_salary')) {
            $query->where(fn ($w) => $w->whereNotNull('salary_min')->orWhereNotNull('salary_max'));
        }

        // Per-category counts over the same filters EXCEPT the category
        // itself, so the counts stay comparable while browsing.
        $categoryCounts = (clone $query)
            ->selectRaw('category, count(*) as aggregate')
            ->whereNotNull('category')
            ->groupBy('category')
            ->pluck('aggregate', 'category')
            ->all();

        $jobs = $query->orderByDesc('created_at')->paginate(12)->withQueryString();

        $divisions = Division::orderBy('name_bn')->get();

        return view('jobs.index', [
            'jobs' => $jobs,
            'divisions' => $divisions,
            'districts' => $districts,
            'upazilas' => $upazilas,
            // Slug lookups for the cascade data-parent attributes
            // (district option -> division slug, upazila option ->
            // district slug).
            'divisionSlugs' => $divisions->pluck('slug', 'id'),
            'districtSlugs' => $districts->pluck('slug', 'id'),
            'selectedDivision' => $selectedDivision,
            'selectedDistrict' => $selectedDistrict,
            'selectedUpazila' => $selectedUpazila,
            'categories' => Job::CATEGORIES,
            'categoryCounts' => $categoryCounts,
        ]);
    }

    public function show(int $id)
    {
        $job = Job::live()->with(['madrasah', 'district'])->findOrFail($id);

        return view('jobs.show', compact('job'));
    }

    /**
     * Simple job application (Phase 2). Stored in the database; the
     * admin + the madrasah's reps are notified in-app, and a queued
     * email goes out (live mail needs MAIL_* from Brevo/Resend —
     * BDIX plans forbid bulk SMTP, so nothing is sent directly).
     */
    public function apply(Request $request, int $id)
    {
        $job = Job::live()->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        // One application per phone per job within 30 days — a
        // double-submit (or a repeat tap) must not spam the madrasah.
        $recentDuplicate = JobApplication::where('job_id', $job->id)
            ->where('phone', $validated['phone'])
            ->where('created_at', '>=', now()->subDays(30))
            ->exists();
        if ($recentDuplicate) {
            return back()->withInput()->with('error', 'এই ফোন নম্বর দিয়ে এই চাকরিতে গত ৩০ দিনের মধ্যে ইতিমধ্যে আবেদন করা হয়েছে।');
        }

        $application = JobApplication::create(array_merge($validated, ['job_id' => $job->id]));

        // Admins + this madrasah's reps get an in-app notification;
        // admins (and reps, if any) also get a queued email.
        Notify::newJobApplication($application);

        return redirect()->route('jobs.show', $job->id)->with(
            'success',
            __('ui.flash.job_applied')
        );
    }
}
