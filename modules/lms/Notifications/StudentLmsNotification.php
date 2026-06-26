<?php

namespace Modules\LMS\Notifications;

use Illuminate\Notifications\Notification;

class StudentLmsNotification extends Notification
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        private readonly string $notificationType,
        private readonly array $data,
    ) {}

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
        return [
            ...$this->data,
            'notification_type' => $this->notificationType,
            'category' => 'lms',
        ];
    }

    public function databaseType(object $notifiable): string
    {
        return 'lms.student.'.$this->notificationType;
    }
}
