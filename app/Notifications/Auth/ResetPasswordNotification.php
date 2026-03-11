<?php

namespace App\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $token
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $frontendUrl = rtrim((string) env('FRONTEND_URL', config('app.url')), '/');
        $resetUrl = $frontendUrl.'/reset-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);

        return (new MailMessage())
            ->subject('Yeu cau dat lai mat khau')
            ->greeting('Xin chao '.$notifiable->name.',')
            ->line('Chung toi da nhan duoc yeu cau dat lai mat khau cho tai khoan cua ban.')
            ->action('Dat lai mat khau', $resetUrl)
            ->line('Link nay se het han sau '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' phut.')
            ->line('Neu ban khong yeu cau dat lai mat khau, vui long bo qua email nay.');
    }
}
