<?php

namespace App\Http\Controllers;

use App\Models\Madrasah;

class BoardController extends Controller
{
    /** Board landing page, e.g. /board/befaq — indexable list per board (SEO). */
    public function show(string $slug)
    {
        $board = Madrasah::BOARD_SLUGS[$slug] ?? abort(404);

        $madrasahs = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)->where('board', $board)
            ->orderBy('name_bn')->paginate(12);

        // Other boards that actually have verified madrasahs (internal links).
        $otherBoards = collect(Madrasah::BOARD_SLUGS)
            ->except($slug)
            ->map(fn ($name, $s) => [
                'slug' => $s,
                'name' => $name,
                'count' => Madrasah::where('verified', true)->where('board', $name)->count(),
            ])
            ->filter(fn ($b) => $b['count'] > 0)
            ->values();

        return view('boards.show', compact('slug', 'board', 'madrasahs', 'otherBoards'));
    }
}
