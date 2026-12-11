<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Madrasah;
use App\Models\MadrasahUpdateRequest;
use App\Support\Notify;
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

    /** The rep's own update requests, newest first — including rejected ones with the admin's reason. */
    public function index(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        return view('representatives.update-requests.index', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'labels' => collect(UpdateRequestFields::EDITABLE)
                ->mapWithKeys(fn ($f) => [$f => UpdateRequestFields::label($f)])->all(),
            'requests' => $madrasah->updateRequests()->with('user')->orderByDesc('created_at')->paginate(10),
        ]);
    }

    public function create(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        return view('representatives.update-requests.create', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $madrasah,
            'labels' => collect(UpdateRequestFields::EDITABLE)
                ->mapWithKeys(fn ($f) => [$f => UpdateRequestFields::label($f)])->all(),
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

        // A map pin needs BOTH coordinates — reject a half-filled
        // pair (setting one while clearing the other would break it).
        $latSet = $validated['latitude'] ?? null;
        $lngSet = $validated['longitude'] ?? null;
        if (($latSet === null) xor ($lngSet === null)) {
            return back()->withInput()
                ->withErrors(['latitude' => __('ui.admin.coordinates_both_required')]);
        }

        $changes = UpdateRequestFields::diff($madrasah, $validated);

        if ($changes === []) {
            return back()->withInput()->with('error', __('ui.flash.no_changes'));
        }

        $updateRequest = MadrasahUpdateRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $request->user()->id,
            'changes' => $changes,
            'status' => 'pending',
        ]);

        Notify::newUpdateRequest($updateRequest);

        return redirect()->route('rep.update-requests.create', $madrasah)
            ->with('success', __('ui.flash.update_request_submitted'));
    }
}
