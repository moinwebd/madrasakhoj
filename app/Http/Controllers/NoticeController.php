<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use Illuminate\Http\Request;

/**
 * Admission notice board (Phase 2). Public page lists published notices
 * only. Notices are written by the admin — there is no public notice form.
 */
class NoticeController extends Controller
{
    public function index()
    {
        $notices = Notice::published()->with('madrasah')
            ->orderByRaw('publish_date IS NULL')
            ->orderByDesc('publish_date')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('notices.index', compact('notices'));
    }

    public function create()
    {
        return view('admin.notices.create', [
            'madrasahs' => \App\Models\Madrasah::orderBy('name_bn')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'madrasah_id' => ['nullable', 'exists:madrasahs,id'],
            'publish_date' => ['nullable', 'date'],
            'status' => ['required', 'in:draft,published'],
        ]);

        Notice::create($validated);

        return redirect()->route('admin.dashboard')->with('success', 'নোটিশ সংরক্ষণ করা হয়েছে।');
    }
}
