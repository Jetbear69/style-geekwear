<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = url(route('password.reset', $this->token, absolute: false));

        return (new MailMessage)
            ->subject('Restablece tu contraseña en Style')
            ->view('emails.reset-password', [
                'url' => $url,
                'notifiable' => $notifiable,
                'token' => $this->token,
            ]);
    }
}
