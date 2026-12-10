<?php

namespace Tests\Feature;

use App\Support\Backup;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Backup robustness (Dec 2026 — Moin reported a raw MySQL error from
 * the backup on his Windows XAMPP PC):
 * - mysqldump/mysql are resolved via MYSQLDUMP_PATH/MYSQL_PATH env,
 *   then PATH, then common install locations (incl. C:\xampp\...).
 * - A failed backup never 500s with a raw SQLSTATE: Backup::create()
 *   throws a clear Bengali RuntimeException, the artisan command
 *   exits 1, and the admin panel shows the message as a flash error.
 */
class BackupRobustnessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        // The dead-MySQL tests switch the default connection to mysql.
        // RefreshDatabase rolls its transaction back on the DEFAULT
        // connection when the app is destroyed — so the default must
        // be sqlite again here, or the sqlite transaction stays open
        // and the next test's setUp fails with "already an active
        // transaction".
        config()->set('database.default', 'sqlite');
        DB::purge('mysql');

        parent::tearDown();
    }

    public function test_mysqldump_path_env_override_is_used(): void
    {
        $override = tempnam(sys_get_temp_dir(), 'mysqldump-test-');
        $this->assertNotFalse($override);
        chmod($override, 0755);

        try {
            config()->set('database.connections.mysql.dump_path', $override);

            $this->assertSame($override, Backup::mysqldumpPath());
        } finally {
            @unlink($override);
        }
    }

    public function test_bogus_mysqldump_path_falls_back_to_system_binary(): void
    {
        config()->set('database.connections.mysql.dump_path', '/definitely/not/here/mysqldump');

        $resolved = Backup::mysqldumpPath();

        $this->assertNotSame('/definitely/not/here/mysqldump', $resolved);
        // Either a real system binary (this VM) or null (a machine
        // without one) — never the bogus path.
        if ($resolved !== null) {
            $this->assertFileExists($resolved);
        }
    }

    public function test_backup_create_with_unreachable_database_throws_clear_bengali_error(): void
    {
        $this->pointDefaultConnectionAtDeadMysql();

        try {
            Backup::create();
            $this->fail('Backup::create() must throw when the database is unreachable.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('ব্যাকআপ তৈরি করা যায়নি', $e->getMessage());
            $this->assertStringNotContainsString('SQLSTATE', $e->getMessage());
        }
    }

    public function test_backup_command_fails_gracefully_with_unreachable_database(): void
    {
        $this->pointDefaultConnectionAtDeadMysql();

        $exit = Artisan::call('madrasakhoj:backup');

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('ব্যাকআপ তৈরি করা যায়নি', Artisan::output());
    }

    public function test_admin_backup_create_failure_shows_error_not_500(): void
    {
        $admin = \App\Models\User::where('email', 'admin@madrasakhoj.com')->firstOrFail();
        $this->actingAs($admin);

        $before = glob(Backup::directory().'/madrasakhoj-*.sql') ?: [];

        $this->pointDefaultConnectionAtDeadMysql();

        $response = $this->post(route('admin.backups.create'));

        // No 500: the panel shows the clear error as a flash message.
        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('ব্যাকআপ তৈরি করা যায়নি', session('error'));
        // And no partial (0-byte) backup file is left behind.
        $after = glob(Backup::directory().'/madrasakhoj-*.sql') ?: [];
        $this->assertCount(count($before), $after);
    }

    /** Point the default connection at a MySQL host that cannot exist. */
    private function pointDefaultConnectionAtDeadMysql(): void
    {
        config()->set('database.default', 'mysql');
        config()->set('database.connections.mysql.host', 'invalid.invalid');
        config()->set('database.connections.mysql.port', 3306);
        config()->set('database.connections.mysql.database', 'madrasakhoj');
        config()->set('database.connections.mysql.username', 'root');
        config()->set('database.connections.mysql.password', '');
        DB::purge('mysql');
    }
}
