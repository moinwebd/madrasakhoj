<?php

namespace Tests\Feature;

use App\Mail\ChatMessageMail;
use App\Models\District;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\Message;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Representative ↔ admin chat (one thread per madrasah).
 *
 * - A rep reads/sends only their OWN madrasah's thread (403 otherwise).
 * - The admin reads/replies to any rep conversation.
 * - Pending reps are redirected to rep.pending (not 403, not chat).
 * - Guests are redirected to login (rep side) / the admin login (admin side).
 * - Body is required, string, max 2000; sends are throttled 10/min.
 * - Opening a thread marks the other side's messages read; the
 *   sidebar badges count the unread messages on each side.
 * - A new message notifies the other side (in-app + queued mail),
 *   through the same notifications table the bell reads.
 */
class RepAdminChatTest extends TestCase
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
            'name' => 'Test Madrasah Chat',
            'name_bn' => 'টেস্ট মাদ্রাসা চ্যাট',
            'slug' => 'test-madrasah-chat-'.uniqid(),
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
            'division_id' => $this->district()->division_id,
            'verified' => true,
            'phone' => '01711111111',
        ], $overrides));
    }

    protected function makeUser(string $email): User
    {
        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);
    }

    protected function makeRep(Madrasah $madrasah, ?User $user = null): User
    {
        $user ??= $this->makeUser('rep-'.$madrasah->id.'-'.uniqid().'@example.com');
        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $this->admin()->id,
            'approved_at' => now(),
        ]);

        return $user;
    }

    /** A registered user whose madrasah submission is still pending. */
    protected function makePendingRep(): User
    {
        $user = $this->makeUser('pending-'.uniqid().'@example.com');
        Submission::create([
            'kind' => 'new_madrasah',
            'status' => 'pending',
            'user_id' => $user->id,
            'name' => 'Pending Madrasah',
            'name_bn' => 'অপেক্ষমাণ মাদ্রাসা',
            'type' => 'qawmi',
            'district_id' => $this->district()->id,
        ]);

        return $user;
    }

    protected function sendAsRep(User $rep, Madrasah $madrasah, string $body = 'আসসালামু আলাইকুম, ভর্তি নিয়ে জানতে চাই।')
    {
        return $this->actingAs($rep)->post(route('rep.chat.store', $madrasah), ['body' => $body]);
    }

    protected function hasNotification(User $user, string $kind): bool
    {
        return User::find($user->id)->notifications
            ->contains(fn ($n) => ($n->data['kind'] ?? null) === $kind);
    }

    // --- Rep sends + reads own thread ---

    public function test_rep_can_send_and_read_own_thread(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->sendAsRep($rep, $madrasah)
            ->assertRedirect(route('rep.chat.show', $madrasah))
            ->assertSessionHas('success');

        $this->assertSame(1, Message::count());
        $message = Message::firstOrFail();
        $this->assertSame($madrasah->id, $message->madrasah_id);
        $this->assertSame($rep->id, $message->sender_id);

        $this->actingAs($rep)->get(route('rep.chat.show', $madrasah))
            ->assertOk()
            ->assertSee('আসসালামু আলাইকুম, ভর্তি নিয়ে জানতে চাই।');
    }

    public function test_rep_cannot_read_or_send_in_other_madrasah_thread(): void
    {
        $mine = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'other-'.uniqid()]);
        $rep = $this->makeRep($mine);

        $this->actingAs($rep)->get(route('rep.chat.show', $other))->assertForbidden();
        $this->actingAs($rep)->post(route('rep.chat.store', $other), ['body' => 'হ্যালো'])
            ->assertForbidden();

        $this->assertSame(0, Message::count());
    }

    // --- Admin reads + replies to any conversation ---

    public function test_admin_can_read_and_reply_to_any_conversation(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->sendAsRep($rep, $madrasah);

        $this->actingAs($this->admin())->get(route('admin.chat.index'))
            ->assertOk()
            ->assertSee($madrasah->name_bn)
            ->assertSee('আসসালামু আলাইকুম, ভর্তি নিয়ে জানতে চাই।');

        $this->actingAs($this->admin())->get(route('admin.chat.show', $madrasah))
            ->assertOk()
            ->assertSee('আসসালামু আলাইকুম, ভর্তি নিয়ে জানতে চাই।');

        $this->actingAs($this->admin())->post(route('admin.chat.store', $madrasah), [
            'body' => 'ওয়ালাইকুম আসসালাম, বলুন।',
        ])->assertRedirect(route('admin.chat.show', $madrasah));

        $this->assertSame(2, Message::count());
        $this->actingAs($rep)->get(route('rep.chat.show', $madrasah))
            ->assertOk()
            ->assertSee('ওয়ালাইকুম আসসালাম, বলুন।');
    }

    public function test_admin_inbox_lists_only_madrasahs_with_messages(): void
    {
        $withChat = $this->makeMadrasah();
        $withoutChat = $this->makeMadrasah([
            'name' => 'Silent Madrasah',
            'name_bn' => 'নীরব মাদ্রাসা',
            'slug' => 'silent-'.uniqid(),
        ]);
        $rep = $this->makeRep($withChat);
        $this->makeRep($withoutChat);
        $this->sendAsRep($rep, $withChat);

        $this->actingAs($this->admin())->get(route('admin.chat.index'))
            ->assertOk()
            ->assertSee($withChat->name_bn)
            ->assertDontSee($withoutChat->name_bn);
    }

    public function test_rep_cannot_open_admin_inbox(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->get(route('admin.chat.index'))->assertNotFound();
        $this->actingAs($rep)->get(route('admin.chat.show', $madrasah))->assertNotFound();
    }

    // --- Pending reps + guests ---

    public function test_pending_rep_is_redirected_to_rep_pending(): void
    {
        $pending = $this->makePendingRep();
        $madrasah = $this->makeMadrasah();

        $this->actingAs($pending)->get(route('rep.chat.show', $madrasah))
            ->assertRedirect(route('rep.pending'));
        $this->actingAs($pending)->post(route('rep.chat.store', $madrasah), ['body' => 'হ্যালো'])
            ->assertRedirect(route('rep.pending'));

        $this->assertSame(0, Message::count());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $madrasah = $this->makeMadrasah();

        $this->get(route('rep.chat.show', $madrasah))->assertRedirect('/login');
        $this->post(route('rep.chat.store', $madrasah), ['body' => 'হ্যালো'])->assertRedirect('/login');
        $this->get(route('admin.chat.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.chat.show', $madrasah))->assertRedirect(route('admin.login'));
    }

    // --- Validation + throttling ---

    public function test_message_validation_rejects_empty_and_too_long_body(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        $this->actingAs($rep)->post(route('rep.chat.store', $madrasah), ['body' => ''])
            ->assertSessionHasErrors('body');
        $this->actingAs($rep)->post(route('rep.chat.store', $madrasah), ['body' => str_repeat('অ', 2001)])
            ->assertSessionHasErrors('body');

        $this->assertSame(0, Message::count());
    }

    public function test_admin_reply_validation_rejects_empty_body(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->sendAsRep($rep, $madrasah);

        $this->actingAs($this->admin())->post(route('admin.chat.store', $madrasah), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->assertSame(1, Message::count());
    }

    public function test_send_is_throttled_to_ten_per_minute(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);

        for ($i = 0; $i < 10; $i++) {
            $this->sendAsRep($rep, $madrasah, 'বার্তা '.($i + 1))->assertRedirect();
        }

        $this->sendAsRep($rep, $madrasah, 'বার্তা ১১')->assertStatus(429);
        $this->assertSame(10, Message::count());
    }

    // --- Unread counts + mark-as-read, both sides ---

    public function test_admin_unread_count_drops_when_thread_is_opened(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->sendAsRep($rep, $madrasah);

        $this->assertSame(1, Message::unread()->fromReps()->count());

        // The admin dashboard sidebar badge shows the unread count.
        $this->actingAs($this->admin())->get($this->adminUrl('/dashboard'))
            ->assertOk()
            ->assertSee('>১<', false);

        $this->actingAs($this->admin())->get(route('admin.chat.show', $madrasah))->assertOk();

        $this->assertSame(0, Message::unread()->fromReps()->count());
        $this->assertNotNull(Message::firstOrFail()->read_at);
    }

    public function test_rep_unread_count_drops_when_thread_is_opened(): void
    {
        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->sendAsRep($rep, $madrasah);
        $this->actingAs($this->admin())->post(route('admin.chat.store', $madrasah), [
            'body' => 'ওয়ালাইকুম আসসালাম, বলুন।',
        ]);

        $this->assertSame(1, Message::unread()->fromAdmins()->count());

        // The rep dashboard sidebar badge shows the unread count.
        $this->actingAs($rep)->get('/protinidhi')
            ->assertOk()
            ->assertSee('>১<', false);

        $this->actingAs($rep)->get(route('rep.chat.show', $madrasah))->assertOk();

        $this->assertSame(0, Message::unread()->fromAdmins()->count());
        $this->assertNotNull(Message::where('sender_id', $this->admin()->id)->firstOrFail()->read_at);
        // The rep's own message is untouched by opening the thread.
        $this->assertNull(Message::where('sender_id', $rep->id)->firstOrFail()->read_at);
    }

    // --- Notifications (in-app bell + queued mail) ---

    public function test_rep_message_notifies_admins_and_queues_mail(): void
    {
        Mail::fake();

        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->sendAsRep($rep, $madrasah);

        $this->assertTrue($this->hasNotification($this->admin(), 'chat_message.new'));
        $this->assertFalse($this->hasNotification($rep, 'chat_message.new'));

        Mail::assertQueued(ChatMessageMail::class, function ($mail) use ($madrasah) {
            return $mail->message->madrasah_id === $madrasah->id;
        });
        Mail::assertNotSent(ChatMessageMail::class);

        // The bell: the notification shows in the admin's list and
        // links to the admin thread.
        $this->actingAs($this->admin())->get('/notifications')
            ->assertOk()
            ->assertSee('নতুন বার্তা: টেস্ট মাদ্রাসা চ্যাট');
    }

    public function test_admin_reply_notifies_reps_and_queues_mail(): void
    {
        Mail::fake();

        $madrasah = $this->makeMadrasah();
        $rep = $this->makeRep($madrasah);
        $this->sendAsRep($rep, $madrasah);

        $this->actingAs($this->admin())->post(route('admin.chat.store', $madrasah), [
            'body' => 'ওয়ালাইকুম আসসালাম, বলুন।',
        ])->assertRedirect();

        $this->assertTrue($this->hasNotification($rep, 'chat_message.new'));

        Mail::assertQueued(ChatMessageMail::class, function ($mail) use ($madrasah) {
            return $mail->message->madrasah_id === $madrasah->id
                && $mail->message->sender_id === $this->admin()->id;
        });

        $this->actingAs($rep)->get('/notifications')
            ->assertOk()
            ->assertSee('নতুন বার্তা: টেস্ট মাদ্রাসা চ্যাট');
    }

    public function test_other_rep_gets_no_notification_for_someone_elses_chat(): void
    {
        $mine = $this->makeMadrasah();
        $other = $this->makeMadrasah(['slug' => 'other-'.uniqid()]);
        $rep = $this->makeRep($mine);
        $otherRep = $this->makeRep($other);

        $this->sendAsRep($rep, $mine);
        $this->actingAs($this->admin())->post(route('admin.chat.store', $mine), [
            'body' => 'উত্তর শুধু এই মাদ্রাসার প্রতিনিধির জন্য।',
        ]);

        $this->assertFalse($this->hasNotification($otherRep, 'chat_message.new'));
    }
}
