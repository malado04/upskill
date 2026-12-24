<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject('Choisir un nouveau mot de passe')
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line('Vous avez demandé à changer votre mot de passe sur LMS Pikine Nord.')
            ->action('Choisir un nouveau mot de passe', $url)
            ->line('Ce lien est valable 60 minutes.')
            ->line('Si vous n’avez rien demandé, ignorez ce message : votre mot de passe ne change pas.');
    }
}
