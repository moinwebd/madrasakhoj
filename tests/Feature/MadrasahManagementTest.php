<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Job;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\Report;
use App\Models\Review;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Madrasah Management — separate table pages (Moin's spec §4):
 * All / Pending / Approved / Rejected / Claims / Reported
 * Information, with search, filters, sorting, pagination, bulk
 * approve/reject, admin edit, and admin delete (dependents go
 * with the madrasah; user accounts never do).
 */
class MadrasahManagementTest extends TestCase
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

    protected function district(): District
    {
        return District::where('slug', 'mymensingh')->firstOrFail();
    }

    protected function makeMadrasah(array $overrides = []): Madrasah
    {
        return Madrasah::create(array_merge([
            'name' => 'Mgmt Test Madrasah '.uniqid(),
            'name_bn' => 'ব্যবস্থাপনা টেস্ট মাদ্রাসা',
            'slug' => 'mgmt-test-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
        ], $overrides));
    }

    protected function makeSubmission(array $overrides = []): Submission
    {
        // Each submission needs a DISTINCT Bengali name too: the
        // duplicate guard matches on normalized name_bn in the same
        // district, so identical name_bn values would block approval.
        $suffix = substr(uniqid(), -6);

        return Submission::create(array_merge([
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'name' => 'Pending Madrasah '.$suffix,
            'name_bn' => 'অপেক্ষমাণ মাদ্রাসা '.$suffix,
            'type' => 'alia',
            'district_id' => $this->district()->id,
        ], $overrides));
    }

    protected function asAdmin(): static
    {
        return $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_all_madrasahs_table_search_filter_sort_and_pagination(): void
    {
        // Search by name (Bengali name).
        $this->actingAs($this->admin())
            ->get(route('admin.madrasahs.index', ['q' => 'হাটহাজারী']))
            ->assertOk()->assertSee('হাটহাজারী');

        // Filter by type.
        $this->actingAs($this->admin())
            ->get(route('admin.madrasahs.index', ['type' => 'qawmi']))
            ->assertOk()->assertSee('হাটহাজারী')->assertDontSee('তামিরুল মিল্লাত');

        // Sort by name descending: first row differs from ascending.
        $asc = $this->actingAs($this->admin())->get(route('admin.madrasahs.index', ['sort' => 'name_asc']))->getContent();
        $desc = $this->actingAs($this->admin())->get(route('admin.madrasahs.index', ['sort' => 'name_desc']))->getContent();
        $this->assertNotSame($asc, $desc);

        // Pagination: 20 per page on this table. With one extra
        // madrasah (21 total) and oldest-first sort, page 1 holds
        // the 20 seeded rows and page 2 holds only the extra one.
        $extra = $this->makeMadrasah(['name' => 'Extra Page Two Madrasah']);
        $this->actingAs($this->admin())
            ->get(route('admin.madrasahs.index', ['sort' => 'oldest']))
            ->assertOk()->assertDontSee('Extra Page Two Madrasah');
        $this->actingAs($this->admin())
            ->get(route('admin.madrasahs.index', ['sort' => 'oldest', 'page' => 2]))
            ->assertOk()->assertSee('Extra Page Two Madrasah');
    }

    public function test_pending_page_lists_pending_submissions_only(): void
    {
        $pending = $this->makeSubmission();
        $decided = $this->makeSubmission(['status' => 'rejected', 'admin_notes' => 'ভুল তথ্য']);

        $this->actingAs($this->admin())->get(route('admin.madrasahs.pending'))
            ->assertOk()
            ->assertSee($pending->name)
            ->assertDontSee($decided->name);
    }

    public function test_approved_page_lists_verified_madrasahs(): void
    {
        $this->actingAs($this->admin())->get(route('admin.madrasahs.approved'))
            ->assertOk()->assertSee('হাটহাজারী');
    }

    public function test_rejected_page_shows_the_rejection_reason(): void
    {
        $rejected = $this->makeSubmission(['status' => 'rejected', 'admin_notes' => 'ঠিকানা মেলেনি']);

        $this->actingAs($this->admin())->get(route('admin.madrasahs.rejected'))
            ->assertOk()
            ->assertSee($rejected->name_bn)
            ->assertSee('ঠিকানা মেলেনি');
    }

    public function test_rejected_page_has_delete_button_for_each_rejected_submission(): void
    {
        $rejected = $this->makeSubmission(['status' => 'rejected', 'admin_notes' => 'ঠিকানা মেলেনি']);

        $html = $this->actingAs($this->admin())->get(route('admin.madrasahs.rejected'))
            ->assertOk()->getContent();

        $this->assertStringContainsString(route('admin.submissions.destroy', $rejected), $html);
        $this->assertStringContainsString('M3 6h18', $html, 'Trash (delete) icon must be present');
        $this->assertStringContainsString('এই বাতিল জমাটি মুছে ফেলবেন?', $html);
    }

    public function test_admin_can_delete_a_rejected_submission(): void
    {
        $rejected = $this->makeSubmission(['status' => 'rejected', 'admin_notes' => 'ঠিকানা মেলেনি']);

        $this->asAdmin()->delete(route('admin.submissions.destroy', $rejected))
            ->assertRedirect()
            ->assertSessionHas('success', __('ui.flash.submission_deleted'));

        $this->assertDatabaseMissing('submissions', ['id' => $rejected->id]);
    }

    public function test_admin_cannot_delete_a_pending_submission(): void
    {
        $pending = $this->makeSubmission();

        $this->asAdmin()->delete(route('admin.submissions.destroy', $pending))
            ->assertForbidden();

        $this->assertDatabaseHas('submissions', ['id' => $pending->id]);
    }

    public function test_guest_cannot_delete_a_rejected_submission(): void
    {
        $rejected = $this->makeSubmission(['status' => 'rejected']);

        $this->delete(route('admin.submissions.destroy', $rejected))
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('submissions', ['id' => $rejected->id]);
    }

    public function test_bulk_approve_and_bulk_reject(): void
    {
        $a = $this->makeSubmission();
        $b = $this->makeSubmission();
        $c = $this->makeSubmission();

        $this->asAdmin()->post(route('admin.madrasahs.bulk'), [
            'action' => 'approve', 'ids' => [$a->id, $b->id],
        ])->assertRedirect();

        $this->assertSame('approved', $a->fresh()->status);
        $this->assertSame('approved', $b->fresh()->status);
        $this->assertSame('pending', $c->fresh()->status);
        $this->assertSame(2, Madrasah::whereIn('name', [$a->name, $b->name])->count());

        $this->asAdmin()->post(route('admin.madrasahs.bulk'), [
            'action' => 'reject', 'ids' => [$c->id], 'admin_notes' => 'একসাথে বাতিল',
        ])->assertRedirect();
        $this->assertSame('rejected', $c->fresh()->status);
        $this->assertSame('একসাথে বাতিল', $c->fresh()->admin_notes);
    }

    public function test_admin_can_edit_name_type_district_and_eiin(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->actingAs($this->admin())->get(route('admin.madrasahs.edit', $madrasah))
            ->assertOk()->assertSee('মাদ্রাসা সম্পাদনা');

        $this->asAdmin()->put(route('admin.madrasahs.update', $madrasah), [
            'name' => 'Edited Name',
            'name_bn' => 'সম্পাদিত নাম',
            'slug' => $madrasah->slug,
            'type' => 'alia',
            'district_id' => $this->district()->id,
            'eiin' => '123456',
            'verified' => '1',
        ])->assertRedirect();

        $madrasah->refresh();
        $this->assertSame('Edited Name', $madrasah->name);
        $this->assertSame('alia', $madrasah->type);
        $this->assertSame('123456', $madrasah->eiin);
    }

    public function test_admin_delete_removes_dependents_but_not_user_accounts(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = User::factory()->create(['email' => 'del-rep-'.uniqid().'@example.com', 'password' => Hash::make('password'), 'is_admin' => false]);
        MadrasahRepresentative::create(['user_id' => $rep->id, 'madrasah_id' => $madrasah->id, 'status' => 'approved', 'approved_by' => $this->admin()->id, 'approved_at' => now()]);
        $job = Job::create([
            'madrasah_id' => $madrasah->id, 'title' => 'হিফজ শিক্ষক', 'category' => 'হিফজ শিক্ষক',
            'status' => 'approved', 'deadline' => now()->addMonth(),
        ]);
        $review = Review::create([
            'madrasah_id' => $madrasah->id, 'name' => 'Reviewer', 'rating' => 5,
            'comment' => 'Good', 'status' => 'approved',
        ]);
        $submission = $this->makeSubmission();

        $this->asAdmin()->delete(route('admin.madrasahs.destroy', $madrasah))->assertRedirect();

        $this->assertDatabaseMissing('madrasahs', ['id' => $madrasah->id]);
        $this->assertDatabaseMissing('jobs', ['id' => $job->id]);
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseMissing('madrasah_representatives', ['madrasah_id' => $madrasah->id]);
        // The user account itself is never deleted.
        $this->assertDatabaseHas('users', ['id' => $rep->id]);
        // An unrelated submission is untouched.
        $this->assertDatabaseHas('submissions', ['id' => $submission->id]);
    }

    public function test_public_report_is_saved_pending_and_admin_can_resolve_it(): void
    {
        $madrasah = Madrasah::where('slug', 'hathazari-madrasah')->firstOrFail();

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('reports.store', $madrasah->slug), [
                'name' => 'Reporter', 'contact' => '01700000002',
                'message' => 'ফোন নম্বরটি ভুল মনে হচ্ছে',
            ])->assertRedirect();

        $report = Report::where('madrasah_id', $madrasah->id)->firstOrFail();
        $this->assertSame('pending', $report->status);
        // The profile itself is unchanged by a report.
        $this->assertNotSame('01700000002', $madrasah->fresh()->phone);

        $this->actingAs($this->admin())->get(route('admin.madrasahs.reports'))
            ->assertOk()->assertSee('ফোন নম্বরটি ভুল মনে হচ্ছে');

        $this->asAdmin()->post(route('admin.reports.resolve', $report))->assertRedirect();
        $this->assertSame('resolved', $report->fresh()->status);
    }

    public function test_claims_page_lists_claim_requests(): void
    {
        $madrasah = $this->makeMadrasah();
        $claim = Submission::create([
            'kind' => 'claim', 'status' => 'pending',
            'madrasah_id' => $madrasah->id,
            'name' => $madrasah->name, 'type' => $madrasah->type,
            'district_id' => $madrasah->district_id,
            'claimant_name' => 'Claimant Person', 'claimant_email' => 'claimant@example.com',
        ]);

        $this->actingAs($this->admin())->get(route('admin.madrasahs.claims'))
            ->assertOk()->assertSee('Claimant Person');
    }
}
