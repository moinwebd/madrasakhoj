<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Madrasah;
use App\Models\MadrasahUpdateRequest;
use App\Support\UpdateRequestFields;
use Illuminate\Http\Request;

/**
 * Profile update requests (Phase 2). A representative proposes field
 * changes; the record stays pending and the LIVE profile is not
 * touched until an admin approves it.
 */
class UpdateRequestController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    public function create(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        return view('representatives.update-requests.create', [
            'madrasah' => $madrasah,
            'labels' => UpdateRequestFields::LABELS,
            'types' => Madrasah::TYPES,
            'genders' => Madrasah::GENDERS,
            'levels' => Madrasah::LEVELS,
            'pending' => $madrasah->updateRequests()->pending()
                ->with('user')->orderByDesc('created_at')->get(),
        ]);
    }

    public function store(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        $validated = $request->validate(UpdateRequestFields::rules());

        $changes = UpdateRequestFields::diff($madrasah, $validated);

        if ($changes === []) {
            return back()->withInput()->with('error', 'কোনো পরিবর্তন হয়নি — বর্তমান তথ্যের সাথে মিল আছে।');
        }

        MadrasahUpdateRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $request->user()->id,
            'changes' => $changes,
            'status' => 'pending',
        ]);

        return redirect()->route('rep.dashboard', ['madrasah' => $madrasah->id])
            ->with('success', 'তথ্য হালনাগাদের অনুরোধ জমা হয়েছে — অ্যাডমিন যাচাই করে অনুমোদন করলে তবেই প্রোফাইলে দেখাবে।');
    }
}
