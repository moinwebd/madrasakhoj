<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\MadrasahController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\UpazilaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MadrasahController::class, 'home'])->name('home');
Route::get('/madrasahs', [MadrasahController::class, 'index'])->name('madrasahs.index');
Route::get('/madrasahs/{slug}', [MadrasahController::class, 'show'])->name('madrasahs.show');
Route::get('/jela/{slug}', [MadrasahController::class, 'district'])->name('districts.show');

// Upazila + city pages (SEO): all 503 upazilas, 12 city-corporation cities.
Route::get('/upazila/{slug}', [UpazilaController::class, 'show'])->name('upazilas.show');
Route::get('/shohor/{slug}', [CityController::class, 'show'])->name('cities.show');

// Sitemap for Google Search Console.
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Jobs (চাকরি) — admin-approved vacancies only.
Route::get('/chakri', [JobController::class, 'index'])->name('jobs.index');
Route::get('/chakri/{id}', [JobController::class, 'show'])->name('jobs.show');
Route::redirect('/jobs', '/chakri', 301);

// Admin skeleton (read-only). TODO: auth middleware before live.
Route::get('/admin', [AdminController::class, 'dashboard'])->name('admin.dashboard');
