<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\District;
use App\Models\LinkCheck;
use App\Models\Madrasah;
use App\Models\Submission;
use App\Models\User;
use App\Models\VerificationHistory;
use App\Support\Backup;
use App\Support\Duplicates;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function admin(): User
    {
        return User::where('email', 'admin@madrasakhoj.com')->firstOrFail();
    }

    protected function district(string $slug = 'mymensingh'): District
    {
        return District::where('slug', $slug)->firstOrFail();
    }

    protected function makeMadrasah(array $overrides = []): Madrasah
    {
        return Madrasah::create(array_merge([
            'name' => 'Test Madrasah Alpha',
            'name_bn' => 'টেস্ট মাদ্রাসা আলফা',
            'slug' => 'test-madrasah-alpha-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
        ], $overrides));
    }

    // --- Admin-only access ---

    public function test_guest_is_redirected_to_login_from_new_admin_pages(): void
    {
        // Guests are sent to the admin login page from admin routes
        // (Moin, 10 Dec 2026); only logged-in non-admins get a 404.
        foreach ([$this->adminUrl('/jachai'), $this->adminUrl('/duplicates'), $this->adminUrl('/karjokolap'), $this->adminUrl('/amdani'), $this->adminUrl('/link'), $this->adminUrl('/backup')] as $url) {
            $this->get($url)->assertRedirect($this->adminUrl());
        }
    }

    public function test_non_admin_user_gets_404_on_new_admin_pages(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)->get($this->adminUrl('/jachai'))->assertNotFound();
        $this->actingAs($user)->get($this->adminUrl('/backup'))->assertNotFound();
    }

    public function test_admin_can_open_new_admin_pages(): void
    {
        $this->actingAs($this->admin());
        foreach ([$this->adminUrl('/jachai'), $this->adminUrl('/duplicates'), $this->adminUrl('/karjokolap'), $this->adminUrl('/amdani'), $this->adminUrl('/link'), $this->adminUrl('/backup')] as $url) {
            $this->get($url)->assertOk();
        }
    }

    // --- CSV import ---

    protected function csvFile(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('import.csv', $content);
    }

    public function test_csv_preview_validates_rows_and_flags_duplicates(): void
    {
        $existing = $this->makeMadrasah([
            'name' => 'Duplicate Madrasah',
            'name_bn' => 'ডুপ্লিকেট মাদ্রাসা',
            'slug' => 'duplicate-madrasah',
            'phone' => '01799999999',
        ]);

        $csv = "name,type,district,phone\n"
            ."New Import Madrasah,qawmi,mymensingh,01711111111\n"
            ."{$existing->name},qawmi,mymensingh,01722222222\n"
            ."Bad Row,,mymensingh,\n";

        $response = $this->actingAs($this->admin())
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post($this->adminUrl('/amdani/preview'), ['csv' => $this->csvFile($csv)]);

        $response->assertOk();
        $response->assertSee('New Import Madrasah');
        $response->assertSee('সম্ভাব্য ডুপ্লিকেট');
        $response->assertSee('ধরন সঠিক নয়');

        // Clean up the staged upload file.
        foreach (glob(storage_path('app/private/imports/*.csv')) as $f) {
            unlink($f);
        }
    }

    public function test_csv_confirm_imports_valid_rows_as_unverified(): void
    {
        $csv = "name,type,district,phone\n"
            ."Fresh Import Madrasah,qawmi,mymensingh,01733333333\n"
            ."Bad Row,,mymensingh,\n";

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class);

        $preview = $this->post($this->adminUrl('/amdani/preview'), ['csv' => $this->csvFile($csv)]);
        $preview->assertOk();

        // The preview stores the file under a random token; find it.
        $files = glob(storage_path('app/private/imports/*.csv'));
        $this->assertNotEmpty($files);
        $token = basename($files[0], '.csv');

        $confirm = $this->post($this->adminUrl('/amdani/confirm'), ['token' => $token, 'rows' => [0, 1]]);
        $confirm->assertRedirect(route('admin.dashboard'));

        $imported = Madrasah::where('name', 'Fresh Import Madrasah')->first();
        $this->assertNotNull($imported);
        $this->assertFalse($imported->verified);
        $this->assertSame('csv-import', $imported->source);
        $this->assertNull(Madrasah::where('name', 'Bad Row')->first());
        $this->assertFalse(is_file($files[0]), 'Staged CSV file should be deleted after confirm.');
    }

    public function test_csv_export_downloads_all_madrasahs(): void
    {
        $response = $this->actingAs($this->admin())->get($this->adminUrl('/roptani'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Hathazari', $response->streamedContent());
    }

    // --- Duplicate detection ---

    public function test_duplicate_detection_by_name_and_phone(): void
    {
        $a = $this->makeMadrasah([
            'name' => 'Nakol Madrasah',
            'name_bn' => 'নকল মাদ্রাসা',
            'slug' => 'nakol-madrasah-a',
            'phone' => '01700000001',
        ]);
        // Same name with different spacing, same district.
        $b = $this->makeMadrasah([
            'name' => 'Nakol  Madrasah',
            'name_bn' => 'নকল  মাদ্রাসা',
            'slug' => 'nakol-madrasah-b',
            'phone' => '01700000002',
        ]);
        // Same phone, different district.
        $dhaka = $this->district('dhaka');
        $c = $this->makeMadrasah([
            'name' => 'Completely Different',
            'name_bn' => 'সম্পূর্ণ আলাদা',
            'slug' => 'completely-different',
            'district_id' => $dhaka->id,
            'division_id' => $dhaka->division_id,
            'phone' => '01700000001',
        ]);

        $pairs = Duplicates::findAll();
        $pairIds = array_map(fn ($p) => [$p['a']->id, $p['b']->id], $pairs);

        $this->assertContains([$a->id, $b->id], $pairIds);
        $this->assertContains([$a->id, $c->id], $pairIds);

        // The report page lists them.
        $this->actingAs($this->admin())->get($this->adminUrl('/duplicates'))
            ->assertOk()->assertSee('নকল মাদ্রাসা');
    }

    public function test_submission_approval_is_blocked_when_duplicate_exists(): void
    {
        $existing = $this->makeMadrasah([
            'name' => 'Blocked Madrasah',
            'name_bn' => 'ব্লকড মাদ্রাসা',
            'slug' => 'blocked-madrasah',
            'phone' => '01744444444',
        ]);

        $submission = Submission::create([
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'name' => 'Blocked Madrasah',
            'name_bn' => 'ব্লকড মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => $existing->district_id,
            'phone' => '01744444444',
        ]);

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.approve', $submission))
            ->assertRedirect();

        $this->assertSame('pending', $submission->fresh()->status);
        $this->assertSame(1, Madrasah::where('name', 'Blocked Madrasah')->count());
    }

    // --- Verification history + activity log ---

    public function test_verify_records_history_and_activity_log(): void
    {
        $madrasah = $this->makeMadrasah(['verified' => false]);

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.madrasahs.verify', $madrasah))
            ->assertRedirect();

        $this->assertTrue($madrasah->fresh()->verified);
        $this->assertDatabaseHas('verification_histories', [
            'madrasah_id' => $madrasah->id,
            'action' => 'verified',
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'madrasah.verify']);

        // Admin detail page shows the history.
        $this->actingAs($this->admin())->get(route('admin.madrasahs.show', $madrasah))
            ->assertOk()->assertSee('যাচাই করা হয়েছে');
    }

    public function test_unverify_records_history_and_hides_madrasah(): void
    {
        $madrasah = $this->makeMadrasah(['verified' => true]);

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.madrasahs.unverify', $madrasah), ['notes' => 'তথ্য ভুল পাওয়া গেছে'])
            ->assertRedirect();

        $this->assertFalse($madrasah->fresh()->verified);
        $this->assertDatabaseHas('verification_histories', [
            'madrasah_id' => $madrasah->id,
            'action' => 'unverified',
        ]);
    }

    public function test_approving_a_submission_logs_activity(): void
    {
        $submission = Submission::create([
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'name' => 'Logged Madrasah',
            'name_bn' => 'লগড মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
        ]);

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('admin.submissions.approve', $submission));

        $this->assertSame('approved', $submission->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'submission.approve']);
        $this->assertDatabaseHas('verification_histories', ['action' => 'created']);
    }

    public function test_dashboard_shows_analytics_and_recent_activity(): void
    {
        $this->actingAs($this->admin())->get($this->adminUrl('/dashboard'))
            ->assertOk()
            ->assertSee('পরিসংখ্যান')
            ->assertSee('ধরন অনুযায়ী মাদ্রাসা')
            ->assertSee('বিভাগ অনুযায়ী মাদ্রাসা')
            ->assertSee('যাচাই কেন্দ্র');
    }

    // --- Broken-link command ---

    public function test_check_links_command_records_statuses(): void
    {
        Http::fake([
            'ok.example/*' => Http::response(null, 200),
            'broken.example/*' => Http::response(null, 404),
            'down.example/*' => function () {
                throw new ConnectionException('Could not connect');
            },
            '*' => Http::response(null, 404),
        ]);

        $ok = $this->makeMadrasah(['website' => 'http://ok.example/', 'slug' => 'link-ok-'.uniqid()]);
        $broken = $this->makeMadrasah(['website' => 'http://broken.example/page', 'slug' => 'link-broken-'.uniqid()]);
        $down = $this->makeMadrasah(['website' => 'http://down.example/', 'slug' => 'link-down-'.uniqid()]);

        $exit = Artisan::call('madrasakhoj:check-links');
        $this->assertSame(0, $exit);

        $this->assertSame('ok', LinkCheck::where('madrasah_id', $ok->id)->first()->status);
        $this->assertSame('broken', LinkCheck::where('madrasah_id', $broken->id)->first()->status);
        $this->assertSame(404, LinkCheck::where('madrasah_id', $broken->id)->first()->http_status);
        $this->assertSame('unreachable', LinkCheck::where('madrasah_id', $down->id)->first()->status);
    }

    // --- Backup & restore ---

    public function test_backup_command_creates_sql_file(): void
    {
        $exit = Artisan::call('madrasakhoj:backup');
        $this->assertSame(0, $exit);

        $files = glob(Backup::directory().'/*.sql');
        $this->assertNotEmpty($files);
        $sql = file_get_contents($files[0]);
        $this->assertStringContainsString('MadrasaKhoj backup', $sql);
        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString('madrasahs', $sql);
    }

    public function test_restore_via_statements_brings_back_deleted_row(): void
    {
        Artisan::call('madrasakhoj:backup');
        // Restore the backup this test just created (the newest
        // madrasakhoj-*.sql file). Only that pattern is used: other
        // files (e.g. upload-*.sql left by restore-upload tests) are
        // not real dumps and must never be picked here.
        $files = glob(Backup::directory().'/madrasakhoj-*.sql');
        $sql = file_get_contents(end($files));

        $target = Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();
        $target->delete();
        $this->assertNull(Madrasah::where('slug', 'hathazari-madrasah')->first());

        Backup::restoreViaStatements($sql);

        $this->assertNotNull(Madrasah::where('slug', 'hathazari-madrasah')->first());
    }

    public function test_restore_command_rejects_missing_file(): void
    {
        $exit = Artisan::call('madrasakhoj:restore', ['file' => 'does-not-exist.sql', '--force' => true]);
        $this->assertSame(1, $exit);
    }

    public function test_backup_download_is_admin_only(): void
    {
        Artisan::call('madrasakhoj:backup');
        $name = basename(glob(Backup::directory().'/*.sql')[0]);

        $this->get(route('admin.backups.download', $name))->assertRedirect($this->adminUrl());

        $this->actingAs($this->admin())
            ->get(route('admin.backups.download', $name))
            ->assertOk();
    }

    // --- Flagged list is scrollable (shows ~4 at a time) ---

    public function test_flagged_list_is_scrollable_and_shows_newest_ten(): void
    {
        // Audit fix (Fix Worker A2): the dashboard previews only the
        // 10 newest flagged madrasahs instead of loading every flagged
        // row — the old "shows all items" assertion is the pre-fix
        // behaviour. The full list lives on the paginated admin pages.
        $flagged = Madrasah::whereNotNull('data_notes')->orderByDesc('created_at')->get();
        $this->assertNotEmpty($flagged, 'Seed data must contain flagged madrasahs for this test.');

        $html = $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();

        // Fixed-height scroll area (~4 rows), not the full long list.
        $this->assertStringContainsString('max-h-96 overflow-y-auto', $html);
        // The 10 newest flagged madrasahs are still rendered (scroll to see).
        // Blade escapes names, so compare against the escaped form.
        foreach ($flagged->take(10) as $m) {
            $this->assertStringContainsString(e($m->displayName()), $html);
        }
    }
}
