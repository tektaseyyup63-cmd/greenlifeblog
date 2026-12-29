<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ManagerMessageNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminUserNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_registered_users(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Ada Yönetici']);
        User::factory()->create(['role' => 'reader', 'name' => 'Deniz Okur']);

        $this->actingAs($admin)->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Kayıtlı kullanıcılar')
            ->assertSee('Deniz Okur')
            ->assertSee('Ada Yönetici');
    }

    public function test_reader_cannot_open_users_page_or_send_notifications(): void
    {
        $reader = User::factory()->create(['role' => 'reader']);

        $this->actingAs($reader)->get(route('admin.users'))->assertForbidden();
        $this->actingAs($reader)->post(route('admin.users.notify'), [
            'title' => 'Merhaba',
            'message' => 'Bu mesaj gönderilmemeli.',
        ])->assertForbidden();
    }

    public function test_admin_notification_is_sent_and_appears_in_reader_notifications_page(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $reader = User::factory()->create(['role' => 'reader']);

        $this->actingAs($admin)->post(route('admin.users.notify'), [
            'title' => 'Yeni keşif dizisi',
            'message' => 'Evreni Keşfet dizisi yayında.',
            'action_url' => route('home'),
        ])->assertRedirect();

        Notification::assertSentTo($reader, ManagerMessageNotification::class, function (ManagerMessageNotification $notification) use ($reader): bool {
            $data = $notification->toArray($reader);

            return $data['title'] === 'Yeni keşif dizisi'
                && $data['message'] === 'Evreni Keşfet dizisi yayında.';
        });
    }

    public function test_notification_message_is_visible_and_marked_read_on_notifications_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reader = User::factory()->create(['role' => 'reader']);

        $reader->notify(new ManagerMessageNotification('Yeni keşif dizisi', 'Evreni Keşfet dizisi yayında.'));

        $this->actingAs($reader)->get(route('notifications'))
            ->assertOk()
            ->assertSee('Yeni keşif dizisi')
            ->assertSee('Evreni Keşfet dizisi yayında.');

        $this->assertCount(0, $reader->fresh()->unreadNotifications);
    }

    public function test_role_filter_limits_recipients(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $author = User::factory()->create(['role' => 'author']);
        $reader = User::factory()->create(['role' => 'reader']);

        $this->actingAs($admin)->post(route('admin.users.notify'), [
            'title' => 'Yazarlar için',
            'message' => 'Yeni yayın akışı hazır.',
            'role' => 'author',
        ])->assertRedirect();

        Notification::assertSentTo($author, ManagerMessageNotification::class);
        Notification::assertNotSentTo($reader, ManagerMessageNotification::class);
    }
}
