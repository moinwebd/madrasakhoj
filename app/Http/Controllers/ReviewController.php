<?php

namespace App\Http\Controllers;

use App\Models\Madrasah;
use App\Models\Review;
use App\Support\Notify;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Public review (Phase 3). Saves as pending — the review is only
     * shown on the profile after the admin approves it in /admin.
     * Validation: name + comment required, rating must be 1-5.
     */
    public function store(Request $request, string $slug)
    {
        $madrasah = Madrasah::where('slug', $slug)->where('verified', true)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        // One pending review per madrasah + reviewer name — a repeat
        // submit while the first is awaiting moderation is rejected.
        // (Reviews carry no phone number, so the name is the
        // identifier here.)
        $pendingReview = Review::where('madrasah_id', $madrasah->id)
            ->where('name', $validated['name'])
            ->where('status', 'pending')
            ->exists();
        if ($pendingReview) {
            return back()->withInput()->with('error', 'আপনার একটি রিভিউ ইতিমধ্যে অপেক্ষমাণ আছে — যাচাই শেষ হলে তবেই নতুন রিভিউ দিতে পারবেন।');
        }

        $review = Review::create(array_merge($validated, [
            'madrasah_id' => $madrasah->id,
            'status' => 'pending',
        ]));

        // Admins + this madrasah's reps get an in-app notification.
        Notify::newReview($review);

        return redirect()->route('madrasahs.show', $madrasah->slug)->with(
            'success',
            __('ui.flash.review_received')
        );
    }
}
