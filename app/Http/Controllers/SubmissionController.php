<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\Submission;
use App\Models\Upazila;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Public "নতুন মাদ্রাসা জমা দিন" form (Phase 2).
 *
 * Nothing is published from here — every submission is saved as pending
 * and only an admin can approve it (see AdminController). All input is
 * validated server-side; Eloquent only, no raw SQL.
 */
class SubmissionController extends Controller
{
    public function create()
    {
        return view('submissions.create', [
            'types' => Madrasah::TYPES,
            'genders' => Madrasah::GENDERS,
            'levels' => Madrasah::LEVELS,
            'boards' => Madrasah::BOARDS,
            'districts' => District::orderBy('name_bn')->get(),
            'upazilas' => Upazila::with('district')->orderBy('name_bn')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_bn' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:' . implode(',', array_keys(Madrasah::TYPES))],
            'district_id' => ['required', 'exists:districts,id'],
            // The upazila must belong to the submitted district — an
            // upazila from another district is a mismatch, not a
            // valid choice.
            'upazila_id' => ['nullable', Rule::exists('upazilas', 'id')->where('district_id', $request->input('district_id'))],
            // Same cross-field rule one level down: the union must
            // belong to the submitted upazila, the village to the
            // submitted union.
            'union_id' => ['nullable', Rule::exists('unions', 'id')->where('upazila_id', $request->input('upazila_id'))],
            'village_id' => ['nullable', Rule::exists('villages', 'id')->where('union_id', $request->input('union_id'))],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'founded_year' => ['nullable', 'integer', 'min:1700', 'max:' . date('Y')],
            'level' => ['nullable', 'in:' . implode(',', array_keys(Madrasah::LEVELS))],
            'gender' => ['nullable', 'in:' . implode(',', array_keys(Madrasah::GENDERS))],
            'muhtamim' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'board' => ['nullable', Rule::in(Madrasah::BOARDS)],
        ]);

        $submission = Submission::create(array_merge($validated, [
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'residential' => $request->boolean('residential'),
        ]));

        // Admins get an in-app notification + a queued email.
        Notify::newSubmission($submission);

        return redirect()->route('submissions.create')->with(
            'success',
            __('ui.flash.submission_received')
        );
    }
}
