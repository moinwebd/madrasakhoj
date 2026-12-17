<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\District;
use App\Models\Madrasah;
use App\Models\Union;
use App\Models\Upazila;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * /sitemap.xml — main pages, all verified madrasahs, all 64
     * districts, all 503 upazilas, all 12 cities, jobs pages.
     * URLs use config('app.url'); in production that must be
     * https://madrasakhoj.com (see .env.example).
     */
    public function index(): Response
    {
        $base = rtrim(config('app.url'), '/');

        $urls = [
            ['loc' => $base.'/', 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => $base.'/madrasahs', 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $base.'/chakri', 'priority' => '0.7', 'changefreq' => 'daily'],
            ['loc' => $base.'/notices', 'priority' => '0.6', 'changefreq' => 'daily',
                'lastmod' => \App\Models\Notice::published()->latest('updated_at')->first(['updated_at'])?->updated_at?->toDateString()],
            ['loc' => $base.'/privacy-policy', 'priority' => '0.5', 'changefreq' => 'monthly', 'lastmod' => '2026-12-11'],
            ['loc' => $base.'/about', 'priority' => '0.5', 'changefreq' => 'monthly', 'lastmod' => '2026-12-11'],
            ['loc' => $base.'/contact', 'priority' => '0.5', 'changefreq' => 'monthly', 'lastmod' => '2026-12-17'],
        ];

        foreach (Madrasah::where('verified', true)->orderBy('slug')->get(['slug', 'updated_at']) as $m) {
            $urls[] = [
                'loc' => $base.'/madrasahs/'.$m->slug,
                'priority' => '0.8',
                'changefreq' => 'weekly',
                'lastmod' => $m->updated_at?->toDateString(),
            ];
        }

        foreach (District::orderBy('slug')->get(['slug']) as $d) {
            $urls[] = ['loc' => $base.'/jela/'.$d->slug, 'priority' => '0.9', 'changefreq' => 'weekly'];
        }

        foreach (Upazila::orderBy('slug')->get(['slug']) as $u) {
            $urls[] = ['loc' => $base.'/upazila/'.$u->slug, 'priority' => '0.7', 'changefreq' => 'weekly'];
        }

        // Union pages only where verified madrasahs exist (no thin pages).
        foreach (Union::whereHas('madrasahs', fn ($q) => $q->where('verified', true))->orderBy('slug')->get(['slug']) as $u) {
            $urls[] = ['loc' => $base.'/union/'.$u->slug, 'priority' => '0.6', 'changefreq' => 'weekly'];
        }

        foreach (City::orderBy('slug')->get(['slug']) as $c) {
            $urls[] = ['loc' => $base.'/shohor/'.$c->slug, 'priority' => '0.8', 'changefreq' => 'weekly'];
        }

        foreach (Madrasah::BOARD_SLUGS as $slug => $board) {
            if (Madrasah::where('verified', true)->where('board', $board)->exists()) {
                $urls[] = ['loc' => $base.'/board/'.$slug, 'priority' => '0.8', 'changefreq' => 'weekly'];
            }
        }

        $urls[] = ['loc' => $base.'/mohila-madrasa', 'priority' => '0.8', 'changefreq' => 'weekly'];
        foreach (District::whereHas('madrasahs', fn ($q) => $q->where('verified', true)->where('gender', 'girls'))->orderBy('slug')->get(['slug']) as $d) {
            $urls[] = ['loc' => $base.'/mohila-madrasa/'.$d->slug, 'priority' => '0.7', 'changefreq' => 'weekly'];
        }

        $urls[] = ['loc' => $base.'/ebtedayee', 'priority' => '0.8', 'changefreq' => 'weekly'];
        foreach (District::whereHas('madrasahs', fn ($q) => $q->where('verified', true)->where('type', 'ebtedayee'))->orderBy('slug')->get(['slug']) as $d) {
            $urls[] = ['loc' => $base.'/ebtedayee/'.$d->slug, 'priority' => '0.7', 'changefreq' => 'weekly'];
        }

        $urls[] = ['loc' => $base.'/blog', 'priority' => '0.7', 'changefreq' => 'weekly'];
        foreach (\App\Models\BlogPost::published()->orderBy('slug')->get(['slug', 'updated_at']) as $post) {
            $urls[] = [
                'loc' => $base.'/blog/'.$post->slug,
                'priority' => '0.7',
                'changefreq' => 'monthly',
                'lastmod' => $post->updated_at?->toDateString(),
            ];
        }

        foreach (\App\Models\Job::live()->orderBy('id')->get(['id', 'updated_at']) as $job) {
            $urls[] = [
                'loc' => $base.'/chakri/'.$job->id,
                'priority' => '0.5',
                'changefreq' => 'weekly',
                'lastmod' => $job->updated_at?->toDateString(),
            ];
        }

        return response()
            ->view('sitemap.index', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }
}
