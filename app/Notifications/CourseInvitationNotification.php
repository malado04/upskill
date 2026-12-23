<?php

namespace App\Notifications;

use App\Models\CourseInvitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail envoyé à l'élève invité dans une classe. */
class CourseInvitationNotification extends Notification
{
    public function __construct(public CourseInvitation $invitation) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $course = $this->invitation->course;
        $teacher = $this->invitation->inviter?->name ?? 'Votre maître';

        return (new MailMessage)
            ->subject("Invitation : {$course->title}")
            ->greeting('Bonjour,')
            ->line("{$teacher} vous invite à rejoindre la classe « {$course->title} » sur LMS Pikine Nord.")
            ->line("Vous pouvez aussi la rejoindre avec le code : {$course->join_code}")
            ->action('Voir l’invitation', route('invitations.show', $this->invitation->token))
            ->line('Si vous n’avez pas encore de compte, créez-le avec cette adresse e-mail : l’invitation vous attendra.');
    }
}
