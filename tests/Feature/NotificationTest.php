<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_mark_all_unread_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $notification = new SubjectActivityNotification([
            'title' => 'Class update', 'message' => 'A new post is available.',
            'url' => '/dashboard', 'activity' => 'announcement',
        ]);
        $user->notify($notification);
        $user->notify($notification);
        $user->notifications()->firstOrFail()->markAsRead();

        $this->actingAs($user)->post('/notifications/read-all')->assertRedirect();

        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
        $this->assertSame(2, $user->fresh()->notifications()->whereNotNull('read_at')->count());
    }
}
