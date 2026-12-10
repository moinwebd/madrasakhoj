<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Job;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Job description editor (Moin, 10 Dec 2026): hand-rolled toolbar with
 * bold / italic / underline / lists / link only — no image button, no
 * image upload, no image paste. Formatting saves through the server
 * sanitizer and renders on the public job page; script / img payloads
 * are stripped; old plain-text descriptions keep rendering.
 */
class JobDescriptionEditorTest extends TestCase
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
            'name' => 'Test Madrasah Editor',
            'name_bn' => 'টেস্ট মাদ্রাসা সম্পাদক',
            'slug' => 'test-madrasah-editor-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
        ], $overrides));
    }

    protected function makeRep(Madrasah $madrasah): User
    {
        $user = User::factory()->create([
            'email' => 'rep-'.$madrasah->id.'@example.com',
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);
        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $this->admin()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }

    protected function jobPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'হিফজ শিক্ষক আবশ্যক',
            'type' => 'হিফজ শিক্ষক',
            'description' => 'অভিজ্ঞ হিফজ শিক্ষক প্রয়োজন।',
            'vacancies' => 2,
            'deadline' => now()->addMonth()->toDateString(),
            'contact' => '01711111111',
        ], $overrides);
    }

    protected function makeApprovedJob(Madrasah $madrasah, User $rep, array $overrides = []): Job
    {
        $this->actingAs($rep)->post(route('rep.jobs.store', $madrasah), $this->jobPayload($overrides));
        $job = Job::firstOrFail();
        $this->actingAs($this->admin())->post(route('admin.jobs.approve', $job));

        return $job->fresh();
    }

    // --- Formatting saves and renders ---

    public function test_formatted_description_saves_and_renders_on_public_job_page(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $description = '<p><b>যোগ্যতা</b></p><ul><li>হিফজ সম্পন্ন</li><li>অভিজ্ঞতা ২ বছর</li></ul><p><a href="https://example.com">বিস্তারিত দেখুন</a></p>';

        $job = $this->makeApprovedJob($madrasah, $rep, ['description' => $description]);

        $this->assertStringContainsString('<b>যোগ্যতা</b>', $job->description);
        $this->assertStringContainsString('<ul>', $job->description);
        $this->assertStringContainsString('<li>হিফজ সম্পন্ন</li>', $job->description);
        $this->assertStringContainsString('<a href="https://example.com"', $job->description);

        $this->get(route('jobs.show', $job->id))
            ->assertOk()
            ->assertSee('<b>যোগ্যতা</b>', false)
            ->assertSee('<ul>', false)
            ->assertSee('<li>হিফজ সম্পন্ন</li>', false)
            ->assertSee('<a href="https://example.com"', false);
    }

    public function test_formatted_description_also_sanitizes_on_update(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.jobs.store', $madrasah), $this->jobPayload());
        $job = Job::firstOrFail();

        $this->actingAs($rep)
            ->put(route('rep.jobs.update', [$madrasah, $job]), $this->jobPayload([
                'description' => '<p><i>নতুন</i> বিবরণ</p><script>alert(1)</script>',
            ]))
            ->assertRedirect(route('rep.jobs.index', $madrasah));

        $this->assertStringContainsString('<i>নতুন</i>', $job->fresh()->description);
        $this->assertStringNotContainsString('<script>', $job->fresh()->description);
    }

    // --- XSS / image stripping ---

    public function test_script_and_img_payloads_are_stripped_on_save(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $job = $this->makeApprovedJob($madrasah, $rep, [
            'description' => '<script>alert(1)</script><img src="x" onerror="alert(2)"><p>নিরাপদ লেখা</p><iframe src="https://evil.example"></iframe>',
        ]);

        $this->assertStringNotContainsString('<script>', $job->description);
        $this->assertStringNotContainsString('<img', $job->description);
        $this->assertStringNotContainsString('onerror', $job->description);
        $this->assertStringNotContainsString('<iframe', $job->description);
        $this->assertStringContainsString('নিরাপদ লেখা', $job->description);

        $this->get(route('jobs.show', $job->id))
            ->assertOk()
            ->assertSee('নিরাপদ লেখা')
            ->assertDontSee('<script>', false)
            // The page layout itself has <img> (site logo), so check
            // for the payload's own img instead of any <img>.
            ->assertDontSee('src="x"', false)
            ->assertDontSee('onerror', false);
    }

    public function test_javascript_link_and_event_attributes_are_stripped(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $job = $this->makeApprovedJob($madrasah, $rep, [
            'description' => '<p onclick="alert(1)"><a href="javascript:alert(1)">চাপ দিন</a> <a href="https://example.com">নিরাপদ</a></p>',
        ]);

        $this->assertStringNotContainsString('onclick', $job->description);
        $this->assertStringNotContainsString('javascript:', $job->description);
        $this->assertStringContainsString('<a href="https://example.com"', $job->description);

        $this->get(route('jobs.show', $job->id))
            ->assertOk()
            ->assertDontSee('javascript:', false)
            ->assertDontSee('onclick', false);
    }

    // --- Old plain-text descriptions keep rendering ---

    public function test_plain_text_description_renders_escaped_with_line_breaks(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $job = $this->makeApprovedJob($madrasah, $rep, [
            'description' => "প্রথম লাইন\nদ্বিতীয় লাইন ৫ < ১০",
        ]);

        // Stored as plain text, untouched by the sanitizer.
        $this->assertSame("প্রথম লাইন\nদ্বিতীয় লাইন ৫ < ১০", $job->description);

        $this->get(route('jobs.show', $job->id))
            ->assertOk()
            ->assertSee('প্রথম লাইন')
            ->assertSee('দ্বিতীয় লাইন')
            ->assertSee('<br', false)
            ->assertSee('৫ &lt; ১০', false);
    }

    // --- Toolbar markup: six commands, no image button ---

    public function test_editor_toolbar_has_only_the_six_commands_and_no_image_button(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $response = $this->actingAs($rep)->get(route('rep.jobs.create', $madrasah));

        $response->assertOk();
        $response->assertSee('data-job-editor', false);
        $response->assertSee('data-editor-command="bold"', false);
        $response->assertSee('data-editor-command="italic"', false);
        $response->assertSee('data-editor-command="underline"', false);
        $response->assertSee('data-editor-command="insertUnorderedList"', false);
        $response->assertSee('data-editor-command="insertOrderedList"', false);
        $response->assertSee('data-editor-command="createLink"', false);
        $response->assertDontSee('data-editor-command="image"', false);
        $response->assertDontSee('data-editor-command="insertImage"', false);
    }
}
