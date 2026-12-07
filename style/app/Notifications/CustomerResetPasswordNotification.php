<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerResetPasswordNotification extends Notification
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
        // URL del guard cliente (no la del admin).
        $url = url(route('shop.account.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], absolute: false));

        return (new MailMessage)
            ->subject('Restablece tu contraseña en Style Geek Wear')
            ->view('emails.reset-password', [
                'url' => $url,
                'notifiable' => $notifiable,
                'token' => $this->token,
            ]);
    }
}
