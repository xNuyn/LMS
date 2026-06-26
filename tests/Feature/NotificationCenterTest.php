<?php

use Illuminate\Notifications\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Models\User;

test('authenticated pages share notification center data', function () {
    $user = User::factory()->create();

    $user->notify(new NotificationCenterTestNotification([
        'title' => 'Assignment returned',
        'body' => 'Your teacher returned feedback.',
        'url' => '/lms/student/feedback',
        'category' => 'lms',
    ]));

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('notificationCenter.unreadCount', 1)
            ->where('notificationCenter.items.0.title', 'Assignment returned')
            ->where('notificationCenter.items.0.body', 'Your teacher returned feedback.')
            ->where('notificationCenter.items.0.url', '/lms/student/feedback')
            ->where('notificationCenter.items.0.category', 'lms')
            ->where('notificationCenter.items.0.readAt', null));
});

test('users can view their notification center', function () {
    $user = User::factory()->create();

    $user->notify(new NotificationCenterTestNotification([
        'title' => 'System update',
        'body' => 'A new update is available.',
    ]));

    $response = $this
        ->actingAs($user)
        ->get(route('notifications.index'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->where('unreadCount', 1)
            ->where('notifications.0.title', 'System update')
            ->where('notifications.0.body', 'A new update is available.')
            ->where('notifications.0.category', 'system'));
});

test('students can view notifications inside the student shell', function () {
    $user = User::factory()->create();

    $user->notify(new NotificationCenterTestNotification([
        'title' => 'Student update',
        'body' => 'A student notification is available.',
    ]));

    $response = $this
        ->actingAs($user)
        ->get(route('lms.student.notifications.index'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/student/notifications/index', false)
            ->where('unreadCount', 1)
            ->where('notifications.0.title', 'Student update')
            ->where('notifications.0.body', 'A student notification is available.'));
});

test('users can mark their own notifications as read', function () {
    $user = User::factory()->create();
    $user->notify(new NotificationCenterTestNotification(['title' => 'Unread notification']));

    $notification = $user->notifications()->firstOrFail();

    $this
        ->actingAs($user)
        ->post(route('notifications.read', ['notification' => $notification->id]))
        ->assertRedirect();

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('users cannot mark another users notification as read', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherUser->notify(new NotificationCenterTestNotification(['title' => 'Private notification']));

    $notification = $otherUser->notifications()->firstOrFail();

    $this
        ->actingAs($user)
        ->post(route('notifications.read', ['notification' => $notification->id]))
        ->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

test('users can mark all notifications as read', function () {
    $user = User::factory()->create();
    $user->notify(new NotificationCenterTestNotification(['title' => 'First notification']));
    $user->notify(new NotificationCenterTestNotification(['title' => 'Second notification']));

    $this
        ->actingAs($user)
        ->post(route('notifications.read-all'))
        ->assertRedirect();

    expect($user->unreadNotifications()->count())->toBe(0);
});

class NotificationCenterTestNotification extends Notification
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private readonly array $data) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->data;
    }

    public function databaseType(object $notifiable): string
    {
        return 'testing.notification';
    }
}
