<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Responses\LoginResponse;
use App\Models\User;
use App\Support\Backup;
use App\Support\HtmlSanitizer;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Regression tests for the security audit fixes (Fix Worker B,
 * 10 Dec 2026). One test per fix; see the audit report for the
 * finding each test pins down.
 */
class AuditFixesSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    // --- Fix 1: seeder fails closed in production ---------------------

    /** Switch the app environment for one test, restoring it after. */
    private function withEnvironment(string $env, callable $run): mixed
    {
        $app = app();
        $previous = $app->environment();
        $app->detectEnvironment(fn () => $env);

        try {
            return $run();
        } finally {
            $app->detectEnvironment(fn () => $previous);
        }
    }

    /** Set or clear an env var for one test, restoring it after. */
    private function withEnv(string $key, ?string $value, callable $run): mixed
    {
        $previous = getenv($key);
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        } else {
            putenv($key.'='.$value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        try {
            return $run();
        } finally {
            if ($previous === false) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                putenv($key.'='.$previous);
                $_ENV[$key] = $previous;
                $_SERVER[$key] = $previous;
            }
        }
    }

    public function test_seeder_refuses_to_run_in_production_without_a_password(): void
    {
        $this->withEnvironment('production', function () {
            $this->withEnv('ADMIN_PASSWORD', null, function () {
                config(['admin.path' => 'some-custom-slug']);

                $this->expectException(\RuntimeException::class);
                $this->expectExceptionMessage('ADMIN_PASSWORD');
                (new AdminUserSeeder)->run();
            });
        });

        $this->assertDatabaseMissing('users', ['email' => 'admin@madrasakhoj.com']);
    }

    public function test_seeder_refuses_an_empty_password_in_production(): void
    {
        $this->withEnvironment('production', function () {
            // An empty ADMIN_PASSWORD is the same as unset: the seeder
            // would fall back to its local placeholder — refuse.
            $this->withEnv('ADMIN_PASSWORD', '', function () {
                config(['admin.path' => 'some-custom-slug']);

                $this->expectException(\RuntimeException::class);
                (new AdminUserSeeder)->run();
            });
        });
    }

    public function test_seeder_refuses_the_default_admin_path_in_production(): void
    {
        $this->withEnvironment('production', function () {
            $this->withEnv('ADMIN_PASSWORD', 'StrongTestPass123!', function () {
                config(['admin.path' => 'admin']);

                $this->expectException(\RuntimeException::class);
                $this->expectExceptionMessage('ADMIN_PATH');
                (new AdminUserSeeder)->run();
            });
        });

        $this->assertDatabaseMissing('users', ['email' => 'admin@madrasakhoj.com']);
    }

    public function test_seeder_runs_in_production_with_explicit_password_and_path(): void
    {
        $this->withEnvironment('production', function () {
            $this->withEnv('ADMIN_PASSWORD', 'StrongTestPass123!', function () {
                config(['admin.path' => 'some-custom-slug']);

                (new AdminUserSeeder)->run();
            });
        });

        $admin = User::where('email', 'admin@madrasakhoj.com')->firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertSame('super_admin', $admin->role);
        $this->assertTrue(Hash::check('StrongTestPass123!', $admin->password));
    }

    public function test_seeder_still_works_with_defaults_outside_production(): void
    {
        // Local / testing keep the old behaviour exactly.
        (new AdminUserSeeder)->run();

        $this->assertDatabaseHas('users', [
            'email' => 'admin@madrasakhoj.com',
            'role' => 'super_admin',
        ]);
    }

    // --- Fix 2: HtmlSanitizer control-character href bypass ----------

    public function test_sanitizer_strips_javascript_hrefs_with_tabs_and_control_chars(): void
    {
        $dangerous = [
            'javascript:alert(1)',
            "java\tscript:alert(1)",
            "java\nscript:alert(1)",
            "java\rscript:alert(1)",
            "\x01javascript:alert(1)",
            "\x00javascript:alert(1)",
            'JaVaScRiPt:alert(1)',
            'data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==',
            'vbscript:msgbox(1)',
        ];

        foreach ($dangerous as $href) {
            $out = HtmlSanitizer::sanitize('<a href="'.$href.'">click</a>');
            $this->assertStringNotContainsString(
                'href=',
                $out,
                'href must be stripped for a dangerous scheme'
            );
        }
    }

    public function test_sanitizer_keeps_safe_hrefs(): void
    {
        $out = HtmlSanitizer::sanitize('<a href="https://example.com/page">x</a>');
        $this->assertStringContainsString('href="https://example.com/page"', $out);

        $out = HtmlSanitizer::sanitize('<a href="mailto:hello@example.com">x</a>');
        $this->assertStringContainsString('href="mailto:hello@example.com"', $out);

        $out = HtmlSanitizer::sanitize('<a href="/madrasah/abc">x</a>');
        $this->assertStringContainsString('href="/madrasah/abc"', $out);

        $out = HtmlSanitizer::sanitize('<a href="#top">x</a>');
        $this->assertStringContainsString('href="#top"', $out);
    }

    // --- Fix 3: backup restore allowlist + generic errors ------------

    public function test_restore_rejects_disallowed_statements_before_executing(): void
    {
        $district = \App\Models\District::firstOrFail();
        $originalName = $district->name;

        $sql = "-- MadrasaKhoj backup (php-dumper)\n"
            ."UPDATE `districts` SET `name` = 'PWNED' WHERE `id` = {$district->id};\n";

        try {
            Backup::restoreViaStatements($sql);
            $this->fail('A disallowed UPDATE statement must be rejected.');
        } catch (\RuntimeException $e) {
            // Generic message only — never the statement or the
            // database error.
            $this->assertStringNotContainsString('UPDATE', $e->getMessage());
            $this->assertStringNotContainsString('PWNED', $e->getMessage());
        }

        // The UPDATE never ran.
        $this->assertSame($originalName, $district->fresh()->name);
    }

    public function test_restore_failure_message_is_generic_not_the_database_error(): void
    {
        $sql = "-- MadrasaKhoj backup (php-dumper)\n"
            ."INSERT INTO `nonexistent_table_xyz` (`id`) VALUES (1);\n";

        try {
            Backup::restoreViaStatements($sql);
            $this->fail('An INSERT into a missing table must fail.');
        } catch (\RuntimeException $e) {
            $this->assertStringNotContainsString('nonexistent_table_xyz', $e->getMessage());
            $this->assertStringNotContainsString('no such table', strtolower($e->getMessage()));
            $this->assertStringContainsString('রিস্টোর ব্যর্থ হয়েছে', $e->getMessage());
        }
    }

    public function test_restore_still_accepts_allowed_statements(): void
    {
        Artisan::call('madrasakhoj:backup');
        $files = glob(Backup::directory().'/madrasakhoj-*.sql');
        $this->assertNotEmpty($files);
        $sql = file_get_contents(end($files));

        $target = \App\Models\Madrasah::firstOrFail();
        $target->delete();
        $this->assertNull(\App\Models\Madrasah::find($target->id));

        Backup::restoreViaStatements($sql);

        $this->assertNotNull(\App\Models\Madrasah::find($target->id));

        // Clean up the backup this test created.
        array_map('unlink', $files);
    }

    // --- Fix 4: backup download / create are super_admin-only --------

    private function makeAdmin(string $role = 'super_admin'): User
    {
        return User::factory()->create([
            'email' => 'audit-'.$role.'@example.com',
            'password' => Hash::make('password'),
            'is_admin' => true,
            'role' => $role,
        ]);
    }

    public function test_backup_download_is_super_admin_only(): void
    {
        $name = 'audit-test-'.uniqid().'.sql';
        file_put_contents(Backup::directory().'/'.$name, '-- test');

        try {
            $plain = $this->makeAdmin('admin');
            $this->actingAs($plain)
                ->get(route('admin.backups.download', $name))
                ->assertNotFound();

            $this->actingAs($this->makeAdmin('super_admin'))
                ->get(route('admin.backups.download', $name))
                ->assertOk();
        } finally {
            @unlink(Backup::directory().'/'.$name);
        }
    }

    public function test_backup_create_is_super_admin_only(): void
    {
        $before = glob(Backup::directory().'/madrasakhoj-*.sql') ?: [];

        $plain = $this->makeAdmin('admin');
        $this->actingAs($plain)
            ->post(route('admin.backups.create'))
            ->assertNotFound();

        $this->actingAs($this->makeAdmin('super_admin'))
            ->post(route('admin.backups.create'))
            ->assertRedirect();

        // Clean up any backup this test created.
        $after = glob(Backup::directory().'/madrasakhoj-*.sql') ?: [];
        foreach (array_diff($after, $before) as $file) {
            @unlink($file);
        }
    }

    // --- Fix 5: post-login intended URL must stay on this host -------

    public function test_admin_login_does_not_redirect_to_a_foreign_intended_url(): void
    {
        $admin = $this->makeAdmin('super_admin');

        $this->withSession([
            'url.intended' => 'https://evil.example.com/'.config('admin.path').'/dashboard',
        ])
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), [
                'email' => $admin->email,
                'password' => 'password',
            ])
            ->assertRedirect($this->adminUrl('/dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_login_still_returns_to_a_same_host_intended_url(): void
    {
        $admin = $this->makeAdmin('super_admin');

        $this->withSession([
            'url.intended' => url($this->adminUrl('/madrasahs')),
        ])
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/login'), [
                'email' => $admin->email,
                'password' => 'password',
            ])
            ->assertRedirect(url($this->adminUrl('/madrasahs')));
    }

    public function test_intended_url_host_check_in_both_login_paths(): void
    {
        $slug = config('admin.path');
        $foreign = 'https://evil.example.com/'.$slug.'/dashboard';
        $sameHost = 'http://localhost/'.$slug.'/dashboard';
        $relative = '/'.$slug.'/dashboard';

        foreach ([new LoginResponse, new AdminAuthController] as $object) {
            $method = new \ReflectionMethod($object, 'isAdminUrl');
            $method->setAccessible(true);

            $this->assertFalse($method->invoke($object, $foreign, 'localhost'));
            $this->assertTrue($method->invoke($object, $sameHost, 'localhost'));
            $this->assertTrue($method->invoke($object, $relative, 'localhost'));
            $this->assertFalse($method->invoke($object, '/login', 'localhost'));
        }
    }

    // --- Fix 6a/6b: HSTS header + session cookie defaults -------------

    public function test_security_headers_include_hsts(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_session_cookie_is_not_secure_by_default_outside_production(): void
    {
        // Testing (like local dev) runs over plain HTTP — the Secure
        // flag must stay off here or login breaks.
        $this->assertFalse((bool) config('session.secure'));
    }
}
