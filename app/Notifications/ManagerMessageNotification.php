<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ManagerMessageNotification extends Notification
{
    use Queueable;

    public function __construct(public string $title, public string $message, public ?string $actionUrl = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return array_filter([
            'type' => 'manager_message',
            'title' => $this->title,
            'message' => $this->message,
            'author' => 'GreenLife Yönetimi',
            'url' => $this->actionUrl,
        ], fn ($value) => $value !== null);
    }
}
