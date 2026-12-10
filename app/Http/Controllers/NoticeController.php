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

    /** Admin notice management — all notices with status filter. */
    public function manage(Request $request)
    {
        $notices = Notice::with('madrasah')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByRaw("CASE status WHEN 'draft' THEN 0 WHEN 'published' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate(20)->withQueryString();

        return view('admin.notices.index', [
            'notices' => $notices,
            'filters' => $request->only(['status']),
        ]);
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

        return redirect()->route('admin.notices.index')->with('success', __('ui.flash.notice_saved'));
    }

    /**
     * Publish / reject a notice (Phase 2, admin-only). Representative
     * notices always arrive as drafts and go public only here.
     */
    public function publish(Notice $notice)
    {
        if ($notice->status === 'published') {
            return back()->with('error', __('ui.flash.notice_already_published'));
        }

        $notice->update(['status' => 'published']);
        \App\Support\AdminLog::record('notice.publish', $notice, 'নোটিশ প্রকাশ করা হয়েছে: '.$notice->title);

        return back()->with('success', __('ui.flash.notice_published'));
    }

    public function reject(Notice $notice)
    {
        if ($notice->status === 'published') {
            return back()->with('error', __('ui.flash.notice_cannot_reject_published'));
        }

        $notice->update(['status' => 'rejected']);
        \App\Support\AdminLog::record('notice.reject', $notice, 'নোটিশ বাতিল করা হয়েছে: '.$notice->title);

        return back()->with('success', __('ui.flash.notice_rejected'));
    }
}
