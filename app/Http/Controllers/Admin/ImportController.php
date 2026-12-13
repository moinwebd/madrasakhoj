<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Madrasah;
use App\Support\AdminLog;
use App\Support\CsvImport;
use App\Support\Duplicates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bulk CSV import / export (Phase 3).
 *
 * Import flow (all admin-only, throttled):
 *   upload → preview (validate every row + flag duplicates)
 *   → confirm (imports only the rows the admin ticked).
 * Imported madrasahs are always verified=false.
 * Export: a streamed CSV of all madrasahs.
 */
class ImportController extends Controller
{
    public function create()
    {
        return view('admin.import.create');
    }

    /** Parse the uploaded CSV and show a row-by-row preview. */
    public function preview(Request $request)
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $token = Str::random(32);
        // Local disk root is storage/app/private, so 'imports/...' lands in
        // storage/app/private/imports/.
        $request->file('csv')->storeAs('imports', $token.'.csv');
        $fullPath = storage_path('app/private/imports/'.$token.'.csv');

        try {
            $parsed = CsvImport::parse($fullPath);
        } catch (\RuntimeException $e) {
            unlink($fullPath);
            return back()->with('error', $e->getMessage());
        }

        $rows = [];
        foreach ($parsed['rows'] as $i => $row) {
            $validated = CsvImport::validateRow($row);
            $duplicates = $validated['errors'] === []
                ? Duplicates::findForRow($validated['data'])
                : [];
            $rows[] = [
                'index' => $i,
                'data' => $validated['data'],
                'errors' => $validated['errors'],
                'duplicates' => $duplicates,
            ];
        }

        return view('admin.import.preview', [
            'token' => $token,
            'rows' => $rows,
        ]);
    }

    /** Import the ticked rows from a previewed file. */
    public function confirm(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string', 'size:32', 'regex:/^[A-Za-z0-9]+$/'],
            'rows' => ['nullable', 'array'],
            'rows.*' => ['integer', 'min:0'],
        ]);

        $fullPath = storage_path('app/private/imports/'.$request->input('token').'.csv');
        if (! is_file($fullPath)) {
            return back()->with('error', __('ui.flash.import_file_missing'));
        }

        try {
            $parsed = CsvImport::parse($fullPath);
        } catch (\RuntimeException $e) {
            unlink($fullPath);
            return back()->with('error', $e->getMessage());
        }

        $selected = collect($request->input('rows', []))->map(fn ($v) => (int) $v)->all();
        $imported = 0;
        $skipped = 0;
        $rowErrors = [];

        // The whole confirm is one transaction: either every ticked
        // row lands, or none does — a crash mid-loop must not leave
        // a half-imported file behind.
        try {
            DB::transaction(function () use ($parsed, $selected, &$imported, &$skipped, &$rowErrors) {
                foreach ($parsed['rows'] as $i => $row) {
                    if (! in_array($i, $selected, true)) {
                        continue;
                    }
                    $validated = CsvImport::validateRow($row);
                    if ($validated['errors'] !== []) {
                        $skipped++;
                        $rowErrors[] = 'সারি '.($i + 1).': '.implode(' ', $validated['errors']);
                        continue;
                    }
                    // Never silently create a duplicate: skip rows that now match
                    // an existing madrasah (e.g. imported twice in a row).
                    if (Duplicates::findForRow($validated['data']) !== []) {
                        $skipped++;
                        $rowErrors[] = 'সারি '.($i + 1).': সম্ভাব্য ডুপ্লিকেট আছে।';
                        continue;
                    }

                    try {
                        $madrasah = Madrasah::create(CsvImport::makeAttributes($validated['data']));
                    } catch (\Throwable $e) {
                        $skipped++;
                        $rowErrors[] = 'সারি '.($i + 1).': সংরক্ষণ করা যায়নি।';
                        continue;
                    }
                    AdminLog::verifyHistory($madrasah, 'imported', 'CSV আমদানি');
                    $imported++;
                }
            });
        } catch (\Throwable $e) {
            // Transaction rolled back — keep the file so the admin
            // can retry the confirm instead of re-uploading.
            return back()->with('error', 'আমদানি করা যায়নি — কোনো সারি সংরক্ষণ করা হয়নি, আবার চেষ্টা করুন।');
        }

        // The file is deleted only after a successful confirm.
        unlink($fullPath);
        AdminLog::record('madrasah.import', null, "CSV আমদানি: {$imported}টি মাদ্রাসা তৈরি হয়েছে, {$skipped}টি বাদ দেওয়া হয়েছে।");

        $message = __('ui.flash.import_done', ['imported' => $imported, 'skipped' => $skipped]);
        if ($rowErrors !== []) {
            $message .= ' '.implode(' ', array_slice($rowErrors, 0, 5));
        }

        return redirect()->route('admin.dashboard')
            ->with('success', $message);
    }

    /** Download all madrasahs as CSV. */
    public function export(): StreamedResponse
    {
        AdminLog::record('madrasah.export', null, 'সব মাদ্রাসা CSV হিসেবে রপ্তানি করা হয়েছে।');

        $columns = [
            'name', 'name_bn', 'type', 'district', 'upazila', 'address',
            'phone', 'email', 'website', 'founded_year', 'muhtamim',
            'teachers_count', 'students_count', 'gender', 'level',
            'residential', 'admission_open', 'eiin', 'elhaqi_number', 'board', 'description',
            'departments', 'facilities', 'boards', 'verified', 'source',
            'last_verified_at',
        ];

        return response()->streamDownload(function () use ($columns) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $columns);
            Madrasah::with(['district', 'upazila'])->orderBy('id')->chunk(200, function ($madrasahs) use ($out) {
                foreach ($madrasahs as $m) {
                    fputcsv($out, array_map(
                        fn ($value) => self::escapeCell($value),
                        [
                            $m->name, $m->name_bn, $m->type,
                            $m->district?->slug, $m->upazila?->slug,
                            $m->address, $m->phone, $m->email, $m->website,
                            $m->founded_year, $m->muhtamim,
                            $m->teachers_count, $m->students_count,
                            $m->gender, $m->level,
                            $m->residential === null ? '' : ($m->residential ? 'হ্যাঁ' : 'না'),
                            $m->admission_open === null ? '' : ($m->admission_open ? 'হ্যাঁ' : 'না'),
                            $m->eiin, $m->elhaqi_number, $m->board, $m->description,
                            $m->departments, $m->facilities, $m->boards,
                            $m->verified ? 'হ্যাঁ' : 'না', $m->source,
                            $m->last_verified_at?->format('Y-m-d'),
                        ]
                    ));
                }
            });
            fclose($out);
        }, 'madrasakhoj-madrasahs-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * CSV formula injection: a cell starting with =, +, -, @ or |
     * (after leading whitespace/control characters) would run as a
     * formula when the CSV is opened in a spreadsheet. Prefixing it
     * with a single quote makes it plain text.
     */
    protected static function escapeCell(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = ltrim($value, " \t\n\r\0\x0B\x00..\x1F");
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', '|'], true)) {
            return "'".$value;
        }

        return $value;
    }
}
