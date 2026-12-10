<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Job;
use Illuminate\Http\Request;

/**
 * Admin job management — all job vacancies with status filter.
 * Approve/reject reuse AdminController (see routes).
 */
class JobAdminController extends Controller
{
    public function index(Request $request)
    {
        $jobs = Job::with(['madrasah', 'creator'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(function ($q2) use ($term) {
                    $q2->where('title', 'like', $term)
                        ->orWhereHas('madrasah', fn ($m) => $m->where('name_bn', 'like', $term)->orWhere('name', 'like', $term));
                });
            })
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate(20)->withQueryString();

        return view('admin.jobs.index', [
            'jobs' => $jobs,
            'filters' => $request->only(['status', 'q']),
        ]);
    }
}
