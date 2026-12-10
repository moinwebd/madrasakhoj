<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Soothing design (Moin, 10 Dec 2026): the site must feel calm and
 * easy on the eyes — warm paper, muted sage emerald, soft tint badges,
 * semibold headings, no pure black, no solid saturated pills.
 * These tests pin the design-system choices so a later change cannot
 * silently bring the harsh look back.
 */
class SoothingDesignTest extends TestCase
{
    use RefreshDatabase;

    private function css(): string
    {
        return file_get_contents(base_path('resources/css/app.css'));
    }

    public function test_design_tokens_are_warm_and_muted(): void
    {
        $css = $this->css();

        // Warm paper page background, warm-white surfaces, soft ink.
        $this->assertStringContainsString('--color-paper: #f7f5ee;', $css);
        $this->assertStringContainsString('--color-white: #fdfcf7;', $css);
        $this->assertStringContainsString('--color-ink: #33413a;', $css);
        $this->assertStringContainsString('--color-line: #e4dfd0;', $css);

        // Muted sage emerald (never saturated), muted gold.
        $this->assertStringContainsString('--color-emerald-950: #1d3a2d;', $css);
        $this->assertStringContainsString('--color-emerald-800: #2f6b52;', $css);
        $this->assertStringContainsString('--color-emerald-700: #3a7d63;', $css);
        $this->assertStringContainsString('--color-amber-400: #d9a94e;', $css);

        // The old harsh values must be gone from the design system.
        $this->assertStringNotContainsString('#064e3b', $css);
        $this->assertStringNotContainsString('#047857', $css);
        $this->assertStringNotContainsString('#1e2b25', $css);
        $this->assertStringNotContainsString('#f4f6f1', $css);
    }

    public function test_badges_are_soft_tints_not_solid_pills(): void
    {
        $css = $this->css();

        // Verified + admission badges: sage / pale-gold tints with a ring.
        $this->assertMatchesRegularExpression('/\.badge-verified\s*\{[^}]*bg-emerald-100/s', $css);
        $this->assertMatchesRegularExpression('/\.badge-admission\s*\{[^}]*bg-amber-100/s', $css);
        // The old solid verified pill (saturated fill + white text) is gone.
        $this->assertDoesNotMatchRegularExpression('/\.badge-verified\s*\{[^}]*bg-emerald-700[^}]*text-white/s', $css);
    }

    public function test_headings_are_semibold_not_bold(): void
    {
        $css = $this->css();
        $this->assertMatchesRegularExpression('/\.section-title\s*\{[^}]*font-semibold/s', $css);
    }

    public function test_rendered_homepage_has_no_harsh_classes(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('text-black', false);
        $response->assertDontSee('text-gray-900', false);
        $response->assertDontSee('bg-emerald-700 text-white', false);
        $response->assertDontSee('bg-emerald-800 text-white', false);
        // Hero heading is semibold, not bold.
        $response->assertSee('font-semibold sm:text-[2.75rem]', false);
    }

    public function test_rendered_listing_uses_soft_badges_and_titles(): void
    {
        $this->seed();

        $response = $this->get('/madrasahs');

        $response->assertOk();
        $response->assertDontSee('text-black', false);
        $response->assertDontSee('bg-emerald-700 text-white', false);
        // Verified badge is the soft tint, card titles are semibold.
        $response->assertSee('badge-verified', false);
        $response->assertSee('<h2 class="mt-4 text-lg font-semibold text-emerald-950">', false);
    }
}
