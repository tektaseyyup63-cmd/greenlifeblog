<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordLink extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset.form', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject('GreenLife şifre yenileme bağlantısı')
            ->greeting('Merhaba!')
            ->line('Hesabınız için şifre yenileme isteği aldık.')
            ->action('Şifremi yenile', $url)
            ->line('Bağlantı 60 dakika geçerlidir. İsteği siz başlatmadıysanız bu e-postayı yok sayabilirsiniz.');
    }
}
