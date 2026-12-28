<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SecurityLoginAlert extends Notification
{
    use Queueable;

    public function __construct(public int $failedAttempts, public string $ipAddress) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => 'security', 'title' => 'Şüpheli giriş denemeleri', 'message' => $this->failedAttempts.' başarısız deneme sonrası giriş yapıldı.', 'ip_address' => $this->ipAddress, 'url' => route('account.settings')];
    }
}
