<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Job;
use App\Models\Madrasah;
use App\Support\AdminLog;
use App\Support\Notify;
use Illuminate\Http\Request;

/**
 * Jobs from a representative (Moin, 10 Dec 2026). A rep may only
 * create jobs for THEIR OWN madrasah, and the job is saved as
 * PENDING — it never goes public until the admin approves it with
 * the existing admin job approve/reject flow.
 */
class RepJobController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    public function create(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        return view('representatives.jobs.create', ['madrasah' => $madrasah]);
    }

    public function store(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'vacancies' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'salary_min' => ['nullable', 'string', 'max:100'],
            'salary_max' => ['nullable', 'string', 'max:100'],
            'deadline' => ['nullable', 'date', 'after_or_equal:today'],
            'contact' => ['nullable', 'string', 'max:255'],
        ]);

        $job = Job::create([
            'title' => $validated['title'],
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'type' => $validated['type'] ?? null,
            'description' => $validated['description'] ?? null,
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

        return redirect()->route('rep.dashboard', ['madrasah' => $madrasah->id])
            ->with('success', __('ui.flash.job_submitted'));
    }
}
