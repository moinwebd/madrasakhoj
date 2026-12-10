<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Madrasah;
use App\Models\Notice;
use App\Support\AdminLog;
use Illuminate\Http\Request;

/**
 * Notices from a representative (Phase 2). A rep may only write
 * notices for THEIR OWN madrasah, and the notice is saved as a
 * DRAFT — it never goes public until the admin publishes it.
 *
 * Editing/deleting is for DRAFT and REJECTED notices only. A
 * rejected notice can be fixed and resubmitted as a draft; a
 * published notice cannot be edited or deleted directly — the rep
 * must write a new draft and the admin publishes it (the old one
 * stays until the admin removes it).
 */
class RepNoticeController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    /** Notices list page (dashboard redesign). */
    public function index(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        return view('representatives.notices.index', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'notices' => $madrasah->notices()->orderByDesc('created_at')->paginate(10),
        ]);
    }

    /** Notice detail page — the rep's own notice, any status. */
    public function show(Request $request, Madrasah $madrasah, Notice $notice)
    {
        $this->representativeMadrasah($request, $madrasah);
        $this->ownNotice($madrasah, $notice);

        return view('representatives.notices.show', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'notice' => $notice,
        ]);
    }

    public function create(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        return view('representatives.notices.create', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'notice' => null,
        ]);
    }

    public function store(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $validated = $this->validateNotice($request);

        Notice::create([
            'madrasah_id' => $madrasah->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'publish_date' => $validated['publish_date'] ?? null,
            // Always a draft: only the admin publishes a notice.
            'status' => 'draft',
        ]);

        return redirect()->route('rep.notices.index', $madrasah)
            ->with('success', __('ui.flash.notice_draft_submitted'));
    }

    public function edit(Request $request, Madrasah $madrasah, Notice $notice)
    {
        $this->representativeMadrasah($request, $madrasah);
        $this->ownDraftNotice($madrasah, $notice);

        return view('representatives.notices.create', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'notice' => $notice,
        ]);
    }

    public function update(Request $request, Madrasah $madrasah, Notice $notice)
    {
        $this->representativeMadrasah($request, $madrasah);
        $this->ownDraftNotice($madrasah, $notice);

        $validated = $this->validateNotice($request);

        $notice->update([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'publish_date' => $validated['publish_date'] ?? null,
            // Stays a draft: only the admin publishes a notice.
            'status' => 'draft',
        ]);

        AdminLog::record('rep.notice.update', $notice, 'প্রতিনিধি খসড়া নোটিশ হালনাগাদ করেছেন: '.$notice->title, $request->user());

        return redirect()->route('rep.notices.index', $madrasah)
            ->with('success', __('ui.flash.notice_updated'));
    }

    public function destroy(Request $request, Madrasah $madrasah, Notice $notice)
    {
        $this->representativeMadrasah($request, $madrasah);
        $this->ownDraftNotice($madrasah, $notice);

        $title = $notice->title;
        $notice->delete();

        AdminLog::record('rep.notice.delete', $notice, 'প্রতিনিধি খসড়া নোটিশ মুছেছেন: '.$title, $request->user());

        return redirect()->route('rep.notices.index', $madrasah)
            ->with('success', __('ui.flash.notice_deleted'));
    }

    /** The notice must belong to the madrasah this rep manages. */
    protected function ownNotice(Madrasah $madrasah, Notice $notice): void
    {
        if ($notice->madrasah_id !== $madrasah->id) {
            abort(403, 'এই নোটিশটি আপনার মাদ্রাসার নয়।');
        }
    }

    /**
     * The notice must belong to the madrasah this rep manages AND
     * still be a draft or rejected. A rejected notice can be fixed
     * and resubmitted (the update resets it to draft); a published
     * notice is off-limits for direct editing (see the class docblock).
     */
    protected function ownDraftNotice(Madrasah $madrasah, Notice $notice): void
    {
        if ($notice->madrasah_id !== $madrasah->id) {
            abort(403, 'এই নোটিশটি আপনার মাদ্রাসার নয়।');
        }

        if (! in_array($notice->status, ['draft', 'rejected'], true)) {
            abort(403, 'শুধু খসড়া বা বাতিল নোটিশ সম্পাদনা করা যায় — প্রকাশিত নোটিশ বদলাতে নতুন খসড়া লিখুন।');
        }
    }

    /** Same rules for creating and editing a notice. */
    protected function validateNotice(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'publish_date' => ['nullable', 'date'],
        ]);
    }
}
