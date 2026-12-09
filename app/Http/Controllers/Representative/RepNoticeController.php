<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Madrasah;
use App\Models\Notice;
use Illuminate\Http\Request;

/**
 * Notices from a representative (Phase 2). A rep may only write
 * notices for THEIR OWN madrasah, and the notice is saved as a
 * DRAFT — it never goes public until the admin publishes it.
 */
class RepNoticeController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    public function create(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        return view('representatives.notices.create', ['madrasah' => $madrasah]);
    }

    public function store(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'publish_date' => ['nullable', 'date'],
        ]);

        Notice::create([
            'madrasah_id' => $madrasah->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'publish_date' => $validated['publish_date'] ?? null,
            // Always a draft: only the admin publishes a notice.
            'status' => 'draft',
        ]);

        return redirect()->route('rep.dashboard', ['madrasah' => $madrasah->id])
            ->with('success', __('ui.flash.notice_draft_submitted'));
    }
}
