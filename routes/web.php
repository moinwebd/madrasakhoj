<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\MadrasahController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\UpazilaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MadrasahController::class, 'home'])->name('home');
Route::get('/madrasahs', [MadrasahController::class, 'index'])->name('madrasahs.index');
Route::get('/madrasahs/{slug}', [MadrasahController::class, 'show'])->name('madrasahs.show');
Route::get('/jela/{slug}', [MadrasahController::class, 'district'])->name('districts.show');

// Comparison — side-by-side table for 2 or 3 madrasahs (/tulona?ids[]=1&ids[]=2).
Route::get('/tulona', [ComparisonController::class, 'show'])->name('madrasahs.compare');

// Favorites — guest bookmarks, no accounts. IDs live in an encrypted
// cookie on the visitor's own browser; no personal data is stored.
Route::get('/pochondo', [FavoriteController::class, 'index'])->name('favorites.index');
Route::post('/madrasahs/{slug}/pochondo', [FavoriteController::class, 'toggle'])
    ->middleware('throttle:30,1')->name('favorites.toggle');

// Upazila + city pages (SEO): all 503 upazilas, 12 city-corporation cities.
Route::get('/upazila/{slug}', [UpazilaController::class, 'show'])->name('upazilas.show');
Route::get('/shohor/{slug}', [CityController::class, 'show'])->name('cities.show');

// Sitemap for Google Search Console.
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Jobs (চাকরি) — admin-approved vacancies only.
Route::get('/chakri', [JobController::class, 'index'])->name('jobs.index');
Route::get('/chakri/{id}', [JobController::class, 'show'])->name('jobs.show');
Route::post('/chakri/{id}/abedon', [JobController::class, 'apply'])
    ->middleware('throttle:10,1')->name('jobs.apply');
Route::redirect('/jobs', '/chakri', 301);

// New madrasah submission — public form, saves as pending (admin reviews).
// Rate-limited: 10 submissions per minute per IP.
Route::get('/joma', [SubmissionController::class, 'create'])->name('submissions.create');
Route::post('/joma', [SubmissionController::class, 'store'])
    ->middleware('throttle:10,1')->name('submissions.store');

// Claim a profile — "এই প্রোফাইলটি আমার". Creates a pending claim only;
// it never changes the profile.
Route::get('/madrasahs/{slug}/dabi', [ClaimController::class, 'create'])->name('claims.create');
Route::post('/madrasahs/{slug}/dabi', [ClaimController::class, 'store'])
    ->middleware('throttle:10,1')->name('claims.store');

// Reviews — public form, saves as pending (admin approves in /admin).
Route::post('/madrasahs/{slug}/review', [ReviewController::class, 'store'])
    ->middleware('throttle:10,1')->name('reviews.store');

// Admission notice board — published notices only.
Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
Route::redirect('/biggopti', '/notices', 301);

// Admin — login required (Fortify, /login) + is_admin flag. Every
// public submission/claim/job stays pending until the admin acts here.
Route::middleware(['auth', 'admin'])->prefix('/admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::post('/submissions/{submission}/approve', [AdminController::class, 'approveSubmission'])->name('admin.submissions.approve');
    Route::post('/submissions/{submission}/reject', [AdminController::class, 'rejectSubmission'])->name('admin.submissions.reject');
    Route::post('/madrasahs/{madrasah}/verify', [AdminController::class, 'verifyMadrasah'])->name('admin.madrasahs.verify');
    Route::post('/jobs/{job}/approve', [AdminController::class, 'approveJob'])->name('admin.jobs.approve');
    Route::post('/jobs/{job}/reject', [AdminController::class, 'rejectJob'])->name('admin.jobs.reject');
    Route::post('/applications/{application}/reviewed', [AdminController::class, 'markApplicationReviewed'])->name('admin.applications.reviewed');
    Route::post('/reviews/{review}/approve', [AdminController::class, 'approveReview'])->name('admin.reviews.approve');
    Route::post('/reviews/{review}/reject', [AdminController::class, 'rejectReview'])->name('admin.reviews.reject');
    Route::get('/notices/create', [NoticeController::class, 'create'])->name('admin.notices.create');
    Route::post('/notices', [NoticeController::class, 'store'])->name('admin.notices.store');
});
