<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\Notice;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Representative notices (Moin, 10 Dec 2026): reps write DRAFT
 * notices for their own madrasah; only DRAFT notices can be edited
 * or deleted by the rep. A published notice cannot be edited
 * directly — the rep writes a new draft and the admin publishes it.
 */
class RepNoticeCrudTest extends TestCase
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
            'name' => 'Test Madrasah Notice',
            'name_bn' => 'টেস্ট মাদ্রাসা নোটিশ',
            'slug' => 'test-madrasah-notice-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
        ], $overrides));
    }

    protected function makeRep(Madrasah $madrasah): User
    {
        $user = User::factory()->create([
            'email' => 'rep-notice-'.$madrasah->id.'@example.com',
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

    protected function noticePayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'ভর্তি পরীক্ষার তারিখ',
            'body' => 'আগামী সোমবার ভর্তি পরীক্ষা অনুষ্ঠিত হবে।',
            'publish_date' => now()->addWeek()->toDateString(),
        ], $overrides);
    }

    protected function makeDraftNotice(Madrasah $madrasah, User $rep): Notice
    {
        $this->actingAs($rep)->post(route('rep.notices.store', $madrasah), $this->noticePayload());

        return Notice::firstOrFail();
    }

    public function test_rep_can_create_a_draft_notice_which_stays_hidden(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)
            ->post(route('rep.notices.store', $madrasah), $this->noticePayload())
            ->assertRedirect(route('rep.dashboard', ['madrasah' => $madrasah->id]))
            ->assertSessionHas('success');

        $notice = Notice::firstOrFail();
        $this->assertSame('draft', $notice->status);
        $this->assertSame($madrasah->id, $notice->madrasah_id);

        // Drafts are invisible to the public.
        $this->get('/notices')->assertDontSee('ভর্তি পরীক্ষার তারিখ');
    }

    public function test_rep_can_edit_a_draft_notice_and_it_stays_draft(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $notice = $this->makeDraftNotice($madrasah, $rep);

        $this->actingAs($rep)->get(route('rep.notices.edit', [$madrasah, $notice]))
            ->assertOk()->assertSee('ভর্তি পরীক্ষার তারিখ');

        $this->actingAs($rep)
            ->put(route('rep.notices.update', [$madrasah, $notice]), $this->noticePayload(['title' => 'ছুটির নোটিশ']))
            ->assertRedirect(route('rep.dashboard', ['madrasah' => $madrasah->id]));

        $this->assertSame('draft', $notice->fresh()->status);
        $this->assertSame('ছুটির নোটিশ', $notice->fresh()->title);
        $this->get('/notices')->assertDontSee('ছুটির নোটিশ');
    }

    public function test_rep_can_delete_a_draft_notice(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $notice = $this->makeDraftNotice($madrasah, $rep);

        $this->actingAs($rep)
            ->delete(route('rep.notices.destroy', [$madrasah, $notice]))
            ->assertRedirect(route('rep.dashboard', ['madrasah' => $madrasah->id]));

        $this->assertDatabaseMissing('notices', ['id' => $notice->id]);
    }

    public function test_rep_cannot_edit_or_delete_a_published_notice(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $notice = $this->makeDraftNotice($madrasah, $rep);
        $notice->update(['status' => 'published']);

        $this->actingAs($rep)->get(route('rep.notices.edit', [$madrasah, $notice]))->assertForbidden();
        $this->actingAs($rep)
            ->put(route('rep.notices.update', [$madrasah, $notice]), $this->noticePayload())
            ->assertForbidden();
        $this->actingAs($rep)
            ->delete(route('rep.notices.destroy', [$madrasah, $notice]))
            ->assertForbidden();

        $this->assertDatabaseHas('notices', ['id' => $notice->id, 'status' => 'published']);
    }

    public function test_rep_cannot_edit_another_madrasahs_notice(): void
    {
        $mine = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'test-madrasah-notice-other-'.uniqid(), 'name_bn' => 'টেস্ট মাদ্রাসা অন্য']);
        $rep = $this->makeRep($mine);
        $otherRep = $this->makeRep($other);
        $notice = $this->makeDraftNotice($other, $otherRep);

        $this->actingAs($rep)->get(route('rep.notices.edit', [$mine, $notice]))->assertForbidden();
        $this->actingAs($rep)
            ->delete(route('rep.notices.destroy', [$mine, $notice]))
            ->assertForbidden();

        $this->assertDatabaseHas('notices', ['id' => $notice->id]);
    }

    public function test_guest_cannot_edit_a_notice(): void
    {
        // The notice is made directly (actingAs persists inside a
        // test, so creating it through the controller would leave
        // the rep logged in for the guest check below).
        $madrasah = $this->makeMadrasah();
        $notice = Notice::create([
            'madrasah_id' => $madrasah->id,
            'title' => 'ভর্তি পরীক্ষার তারিখ',
            'body' => 'আগামী সোমবার ভর্তি পরীক্ষা অনুষ্ঠিত হবে।',
            'status' => 'draft',
        ]);

        $this->get(route('rep.notices.edit', [$madrasah, $notice]))->assertRedirect(route('login'));
    }
}
