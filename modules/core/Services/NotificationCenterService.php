<?php

namespace Modules\Core\Services;

use Illuminate\Notifications\DatabaseNotification;
use Modules\Core\Models\User;
use Modules\Core\Support\Date\DateFormatter;

class NotificationCenterService
{
    public function __construct(private readonly DateFormatter $dates) {}

    /**
     * @return array{unreadCount: int, items: list<array{id: string, type: string, title: string, body: string|null, url: string|null, category: string, readAt: string|null, createdAt: string|null}>}
     */
    public function summary(User $user, int $limit = 5): array
    {
        return [
            'unreadCount' => $user->unreadNotifications()->count(),
            'items' => $this->latestNotifications($user, $limit),
        ];
    }

    /**
     * @return array{unreadCount: int, notifications: list<array{id: string, type: string, title: string, body: string|null, url: string|null, category: string, readAt: string|null, createdAt: string|null}>}
     */
    public function page(User $user, int $limit = 50): array
    {
        return [
            'unreadCount' => $user->unreadNotifications()->count(),
            'notifications' => $this->latestNotifications($user, $limit),
        ];
    }

    public function markAsRead(User $user, string $notificationId): void
    {
        /** @var DatabaseNotification $notification */
        $notification = $user->notifications()->whereKey($notificationId)->firstOrFail();

        $notification->markAsRead();
    }

    public function markAllAsRead(User $user): void
    {
        $user->unreadNotifications()->update(['read_at' => now()]);
    }

    /**
     * @return list<array{id: string, type: string, title: string, body: string|null, url: string|null, category: string, readAt: string|null, createdAt: string|null}>
     */
    private function latestNotifications(User $user, int $limit): array
    {
        return array_values(
            $user->notifications()
                ->latest()
                ->limit($limit)
                ->get()
                ->map(fn (DatabaseNotification $notification): array => $this->serialize($notification))
                ->all(),
        );
    }

    /**
     * @return array{id: string, type: string, title: string, body: string|null, url: string|null, category: string, readAt: string|null, createdAt: string|null}
     */
    private function serialize(DatabaseNotification $notification): array
    {
        $data = $notification->data;
        $type = (string) $notification->type;

        return [
            'id' => (string) $notification->id,
            'type' => $type,
            'title' => $this->stringValue(data_get($data, 'title')) ?? $this->fallbackTitle($type),
            'body' => $this->stringValue(data_get($data, 'body')),
            'url' => $this->urlValue(data_get($data, 'url')),
            'category' => $this->stringValue(data_get($data, 'category')) ?? 'system',
            'readAt' => $this->dates->iso($notification->read_at),
            'createdAt' => $this->dates->iso($notification->created_at),
        ];
    }

    private function fallbackTitle(string $type): string
    {
        return str($type)
            ->afterLast('\\')
            ->replace('.', ' ')
            ->headline()
            ->toString();
    }

    private function stringValue(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return $value;
    }

    private function urlValue(mixed $value): ?string
    {
        $url = $this->stringValue($value);

        if ($url === null || ! str($url)->startsWith(['/', 'http://', 'https://'])) {
            return null;
        }

        return $url;
    }
}
