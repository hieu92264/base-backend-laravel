<?php

namespace App\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationSuccessfulNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Dang ky tai khoan thanh cong')
            ->greeting('Xin chao '.$notifiable->name.',')
            ->line('Tai khoan cua ban da duoc tao thanh cong.')
            ->line('Username: '.$notifiable->username)
            ->line('Email: '.$notifiable->email)
            ->line('Ban co the dang nhap bang username hoac email cung mat khau da dang ky.');
    }
}
