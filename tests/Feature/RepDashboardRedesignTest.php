<?php

namespace Tests\Feature;

use App\Models\ContactClick;
use App\Models\District;
use App\Models\Job;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\Notice;
use App\Models\User;
use App\Notifications\MadrasaKhojNotification;
use App\Support\ProfileCompletion;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Representative dashboard redesign (10 Dec 2026): one long page
 * split into separate pages behind a sidebar. The overview shows
 * only the summary; edit form, logo/cover, notices and jobs each
 * have their own page; account pages let the rep edit their name
 * and change their password.
 */
class RepDashboardRedesignTest extends TestCase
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
            'phone' => '01711111111',
            'email' => 'alpha@example.com',
            'website' => 'https://alpha.example.com',
        ], $overrides));
    }

    protected function makeUser(string $email = 'rep@example.com'): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);
    }

    protected function makeRep(Madrasah $madrasah, ?User $user = null): User
    {
        $user ??= $this->makeUser('rep-'.$madrasah->id.'@example.com');
        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $this->admin()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }

    protected function makeJob(Madrasah $madrasah, array $overrides = []): Job
    {
        return Job::create(array_merge([
            'title' => 'হিফজ শিক্ষক আবশ্যক',
            'madrasah_id' => $madrasah->id,
            'district_id' => $madrasah->district_id,
            'status' => 'approved',
        ], $overrides));
    }

    protected function makeNotice(Madrasah $madrasah, array $overrides = []): Notice
    {
        return Notice::create(array_merge([
            'title' => 'ভর্তি পরীক্ষার তারিখ',
            'body' => 'আগামী সপ্তাহে ভর্তি পরীক্ষা হবে।',
            'madrasah_id' => $madrasah->id,
            'status' => 'draft',
        ], $overrides));
    }

    /** Every new rep page loads for the owning rep. */
    public function test_all_new_rep_pages_load_for_the_owning_rep(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $notice = $this->makeNotice($madrasah);
        $this->makeJob($madrasah);

        $pages = [
            route('rep.dashboard'),
            route('rep.madrasah.show', $madrasah),
            route('rep.madrasah.branding', $madrasah),
            route('rep.update-requests.create', $madrasah),
            route('rep.notices.index', $madrasah),
            route('rep.notices.show', [$madrasah, $notice]),
            route('rep.notices.create', $madrasah),
            route('rep.jobs.index', $madrasah),
            route('rep.jobs.create', $madrasah),
            route('rep.account.edit'),
            route('rep.account.password'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($rep)->get($url)->assertOk();
        }
    }

    /** Guests are sent to login; another rep gets 403 on madrasah pages. */
    public function test_new_rep_pages_enforce_ownership(): void
    {
        $mine = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'other-'.uniqid()]);
        $rep = $this->makeRep($mine);
        $otherRep = $this->makeRep($other);
        $notice = $this->makeNotice($mine);

        $this->get(route('rep.madrasah.show', $mine))->assertRedirect('/login');
        $this->get(route('rep.account.edit'))->assertRedirect('/login');

        foreach ([
            route('rep.madrasah.show', $mine),
            route('rep.madrasah.branding', $mine),
            route('rep.notices.index', $mine),
            route('rep.notices.show', [$mine, $notice]),
            route('rep.jobs.index', $mine),
            route('rep.update-requests.create', $mine),
        ] as $url) {
            $this->actingAs($otherRep)->get($url)->assertForbidden();
        }
    }

    /** The overview shows real counts — views, clicks, completion. */
    public function test_overview_shows_real_counts(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $madrasah->update(['views_count' => 12]);
        ContactClick::create(['madrasah_id' => $madrasah->id, 'channel' => 'phone']);
        ContactClick::create(['madrasah_id' => $madrasah->id, 'channel' => 'phone']);
        ContactClick::create(['madrasah_id' => $madrasah->id, 'channel' => 'phone']);
        ContactClick::create(['madrasah_id' => $madrasah->id, 'channel' => 'website']);
        ContactClick::create(['madrasah_id' => $madrasah->id, 'channel' => 'website']);

        $percent = ProfileCompletion::for($madrasah->fresh())['percent'];

        $response = $this->actingAs($rep)->get('/protinidhi');

        $response->assertOk()
            ->assertSee('স্বাগতম, '.$rep->name)
            ->assertSee('প্রোফাইল দেখা')
            ->assertSee('ফোনে ক্লিক')
            ->assertSee('ওয়েবসাইটে ক্লিক')
            ->assertSee('প্রোফাইল সম্পূর্ণ')
            // Exact stat values (Bengali digits), not just labels.
            ->assertSee('<dd class="mt-1 text-2xl font-semibold text-emerald-950">১২</dd>', false)
            ->assertSee('<dd class="mt-1 text-2xl font-semibold text-emerald-950">৩</dd>', false)
            ->assertSee('<dd class="mt-1 text-2xl font-semibold text-emerald-950">২</dd>', false)
            ->assertSee('প্রোফাইল সম্পূর্ণ: '.\App\Support\Numbers::format($percent).'%');
    }

    /** The overview is a summary — no edit form, no upload forms. */
    public function test_overview_does_not_contain_the_edit_or_upload_forms(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->get('/protinidhi')->assertOk()
            ->assertSee('সাম্প্রতিক কার্যকলাপ')
            ->assertSee('মাদ্রাসার প্রোফাইলের অবস্থা')
            ->assertDontSee('নতুন কভার ছবির অনুরোধ পাঠান')
            ->assertDontSee('নতুন লোগোর অনুরোধ পাঠান')
            ->assertDontSee('তথ্য হালনাগাদের অনুরোধ', false);
    }

    /** The rep layout renders the sidebar drawer + content wrapper. */
    public function test_rep_layout_has_sidebar_and_content_below_the_header(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->get('/protinidhi')->assertOk()
            ->assertSee('data-rep-sidebar', false)
            ->assertSee('data-rep-overlay', false)
            ->assertSee('data-rep-sidebar-toggle', false)
            ->assertSee('madrasakhoj.com')
            ->assertSee('মাদ্রাসার তথ্য')
            ->assertSee('লোগো ও কভার ছবি')
            ->assertSee('আমার প্রোফাইল');
    }

    /** Recent activity merges update requests, notices and jobs. */
    public function test_overview_recent_activity_lists_requests_notices_and_jobs(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->makeNotice($madrasah);
        $this->makeJob($madrasah);

        \App\Models\MadrasahUpdateRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $rep->id,
            'changes' => ['phone' => '01822222222'],
            'status' => 'pending',
        ]);

        $this->actingAs($rep)->get('/protinidhi')->assertOk()
            ->assertSee('তথ্য হালনাগাদের অনুরোধ')
            ->assertSee('ভর্তি পরীক্ষার তারিখ')
            ->assertSee('হিফজ শিক্ষক আবশ্যক');
    }

    /** Important notifications show on the overview. */
    public function test_overview_shows_important_notifications(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $rep->notify(new MadrasaKhojNotification(
            'job.decided', 'চাকরির বিজ্ঞপ্তি প্রকাশিত হয়েছে', 'আপনার বিজ্ঞপ্তিটি প্রকাশিত হয়েছে।'
        ));

        $this->actingAs($rep)->get('/protinidhi')->assertOk()
            ->assertSee('গুরুত্বপূর্ণ নোটিফিকেশন')
            ->assertSee('চাকরির বিজ্ঞপ্তি প্রকাশিত হয়েছে');
    }

    /** The edit page groups its fields; the info page is read-only. */
    public function test_edit_page_groups_fields_and_info_page_is_read_only(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->get(route('rep.update-requests.create', $madrasah))->assertOk()
            ->assertSee('মৌলিক তথ্য')
            ->assertSee('ঠিকানা ও অবস্থান')
            ->assertSee('যোগাযোগের তথ্য')
            ->assertSee('শিক্ষা ও সুবিধা')
            ->assertSee('অতিরিক্ত তথ্য');

        $this->actingAs($rep)->get(route('rep.madrasah.show', $madrasah))->assertOk()
            ->assertSee('মাদ্রাসার তথ্য')
            ->assertSee('টেস্ট মাদ্রাসা আলফা')
            ->assertSee('প্রোফাইল সম্পাদনা করুন')
            ->assertDontSee('name="phone"', false);
    }

    /** Branding page shows current images + the approval flow. */
    public function test_branding_page_shows_logo_and_cover_sections(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->get(route('rep.madrasah.branding', $madrasah))->assertOk()
            ->assertSee('মাদ্রাসার লোগো')
            ->assertSee('কভার ছবি')
            ->assertSee('এখনো কোনো লোগো নেই।')
            ->assertSee('এখনো কোনো কভার ছবি নেই।');
    }

    /** Notices list + detail; another rep cannot read them. */
    public function test_notices_list_and_detail(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $notice = $this->makeNotice($madrasah);
        $published = $this->makeNotice($madrasah, ['title' => 'প্রকাশিত নোটিশ', 'status' => 'published']);

        $this->actingAs($rep)->get(route('rep.notices.index', $madrasah))->assertOk()
            ->assertSee('ভর্তি পরীক্ষার তারিখ')
            ->assertSee('প্রকাশিত নোটিশ');

        $this->actingAs($rep)->get(route('rep.notices.show', [$madrasah, $published]))->assertOk()
            ->assertSee('প্রকাশিত নোটিশ')
            ->assertSee('আগামী সপ্তাহে ভর্তি পরীক্ষা হবে।');
    }

    /** Jobs list shows status; another rep cannot read it. */
    public function test_jobs_list_shows_status(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->makeJob($madrasah, ['status' => 'pending']);

        $this->actingAs($rep)->get(route('rep.jobs.index', $madrasah))->assertOk()
            ->assertSee('হিফজ শিক্ষক আবশ্যক')
            ->assertSee('অপেক্ষমাণ');
    }

    /** The rep can edit their own name; email is read-only. */
    public function test_rep_can_edit_their_name(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->get(route('rep.account.edit'))->assertOk()
            ->assertSee($rep->name)
            ->assertSee($rep->email);

        $this->actingAs($rep)
            ->put(route('rep.account.update'), ['name' => 'নতুন নাম', 'email' => 'changed@example.com'])
            ->assertRedirect(route('rep.account.edit'))
            ->assertSessionHas('success');

        $this->assertSame('নতুন নাম', $rep->fresh()->name);
        $this->assertSame($rep->email, $rep->fresh()->email);
    }

    /** Password change needs the current password; then login works. */
    public function test_rep_can_change_password_with_current_password(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)
            ->put(route('rep.account.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($rep)
            ->put(route('rep.account.password.update'), [
                'current_password' => 'password',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertRedirect(route('rep.account.edit'))
            ->assertSessionHas('success');

        // Still logged in, and the new password works at /login.
        $this->actingAs($rep)->get('/protinidhi')->assertOk();

        auth()->logout();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->post('/login', ['email' => $rep->email, 'password' => 'newpass123'])
            ->assertRedirect('/protinidhi');
    }

    /** Weak new passwords are rejected. */
    public function test_rep_password_change_rejects_weak_passwords(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)
            ->put(route('rep.account.password.update'), [
                'current_password' => 'password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');
    }
}
