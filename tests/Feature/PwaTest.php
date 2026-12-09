<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /** Decode public/manifest.json (fails when it is missing or invalid). */
    protected function manifest(): array
    {
        $path = public_path('manifest.json');
        $this->assertFileExists($path, 'public/manifest.json must exist');

        $decoded = json_decode(file_get_contents($path), true);
        $this->assertNotNull($decoded, 'manifest.json must be valid JSON');

        return $decoded;
    }

    public function test_manifest_has_required_fields(): void
    {
        $manifest = $this->manifest();

        $this->assertSame('মাদ্রাসাখোঁজ — MadrasaKhoj', $manifest['name']);
        $this->assertSame('MadrasaKhoj', $manifest['short_name']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#065f46', $manifest['theme_color']);
        $this->assertSame('#064e3b', $manifest['background_color']);
        $this->assertNotEmpty($manifest['description']);

        $sizes = array_column($manifest['icons'], 'sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);

        $maskable = array_filter(
            $manifest['icons'],
            fn (array $icon) => ($icon['purpose'] ?? '') === 'maskable'
        );
        $this->assertNotEmpty($maskable, 'A maskable 512 icon is required');
    }

    public function test_manifest_icons_exist_with_correct_sizes(): void
    {
        $manifest = $this->manifest();

        $expected = [
            '/images/icon-192.png' => [192, 192],
            '/images/icon-512.png' => [512, 512],
            '/images/icon-512-maskable.png' => [512, 512],
        ];

        foreach ($manifest['icons'] as $icon) {
            $path = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($path, "Manifest icon {$icon['src']} must exist");
            $this->assertGreaterThan(0, filesize($path));

            if (isset($expected[$icon['src']])) {
                [$width, $height] = getimagesize($path);
                $this->assertSame($expected[$icon['src']], [$width, $height]);
            }
        }
    }

    public function test_service_worker_exists_and_covers_offline_fallback(): void
    {
        $path = public_path('sw.js');
        $this->assertFileExists($path, 'public/sw.js must exist');

        $sw = file_get_contents($path);
        $this->assertStringContainsString('madrasakhoj-v1', $sw, 'Cache version must be present');
        $this->assertStringContainsString("'/offline'", $sw, 'The offline page must be precached');
        $this->assertStringContainsString("'/manifest.json'", $sw);
        $this->assertStringContainsString('skipWaiting', $sw, 'New workers must take over');
        $this->assertStringContainsString('caches.delete', $sw, 'Old caches must be cleaned up');
        $this->assertStringContainsString("request.mode === 'navigate'", $sw, 'Navigations need the offline fallback');
        $this->assertStringNotContainsString('Notification', $sw, 'Push notifications are out of scope for this phase');
    }

    public function test_offline_page_loads(): void
    {
        $response = $this->get('/offline');

        $response->assertOk();
        $response->assertSee(__('ui.pwa.offline_heading'), false);
        $response->assertSee(__('ui.pwa.offline_text'), false);
        $response->assertSee('noindex', false);
    }

    public function test_offline_page_loads_in_english(): void
    {
        $response = $this->withSession(['locale' => 'en'])->get('/offline');

        $response->assertOk();
        $response->assertSee('No internet connection', false);
    }

    public function test_layout_includes_manifest_and_theme_color(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('rel="manifest" href="http://localhost/manifest.json"', false);
        $response->assertSee('name="theme-color" content="#065f46"', false);
    }

    public function test_app_js_registers_service_worker(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString('serviceWorker', $js);
        $this->assertStringContainsString("register('/sw.js')", $js);
        $this->assertStringNotContainsString('<script>', $js, 'Registration must not rely on inline scripts (CSP is script-src \'self\')');
    }
}
