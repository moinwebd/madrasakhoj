<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Duplicates;

/**
 * Duplicate report (Phase 3): suspected duplicate pairs, found by
 * normalized name + district or by phone. Nothing is auto-merged —
 * the admin decides what to do with each pair.
 */
class DuplicatesController extends Controller
{
    public function index()
    {
        return view('admin.duplicates.index', [
            'pairs' => Duplicates::findAll(),
        ]);
    }
}
