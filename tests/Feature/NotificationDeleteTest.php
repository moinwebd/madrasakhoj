<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\MadrasaKhojNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Deleting notifications (Stream 3).
 *
 * - A user can delete their own notification; it is gone from
 *   the index afterwards.
 * - A user CANNOT delete another user's notification (403, and
 *   the notification still exists).
 * - "Mark all read" still works alongside the delete button.
 */
class NotificationDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_delete_their_own_notification(): void
    {
        $user = User::factory()->create();
        $user->notify(new MadrasaKhojNotification(
            kind: 'test.delete',
            title: 'মুছে ফেলার পরীক্ষা',
            body: 'এই বিজ্ঞপ্তিটি মুছে ফেলা হবে।',
        ));
        $notification = $user->notifications()->first();
        $this->assertNotNull($notification);

        $response = $this->actingAs($user)
            ->delete(route('notifications.destroy', $notification));

        $response->assertRedirect(route('notifications.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);

        $this->actingAs($user)->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('মুছে ফেলার পরীক্ষা');
    }

    public function test_user_cannot_delete_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owner->notify(new MadrasaKhojNotification(
            kind: 'test.delete',
            title: 'অন্যের বিজ্ঞপ্তি',
            body: 'এটি অন্য ব্যবহারকারীর।',
        ));
        $notification = $owner->notifications()->first();
        $this->assertNotNull($notification);

        $response = $this->actingAs($other)
            ->delete(route('notifications.destroy', $notification));

        $response->assertForbidden();
        $this->assertDatabaseHas('notifications', ['id' => $notification->id]);
    }

    public function test_mark_all_read_still_works(): void
    {
        $user = User::factory()->create();
        $user->notify(new MadrasaKhojNotification(
            kind: 'test.read',
            title: 'পড়া হয়েছে পরীক্ষা',
            body: 'এটি পড়া হয়েছে বলে চিহ্নিত হবে।',
        ));
        $this->assertSame(1, $user->unreadNotifications()->count());

        $this->actingAs($user)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $user->unreadNotifications()->count());
    }
}
