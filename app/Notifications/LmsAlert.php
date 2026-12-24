<?php

namespace App\Notifications;

use App\Notifications\Channels\WhatsAppChannel;
use App\Support\WhatsApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alerte de la plateforme : nouveau travail dans une classe, nouvelle leçon,
 * nouveau cours dans un domaine suivi. Elle s'affiche dans l'espace de la personne,
 * part par e-mail si elle le souhaite, et sur WhatsApp si elle l'a accepté
 * et que le canal WhatsApp est configuré.
 */
class LmsAlert extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $type  travail | lecon | cours
     * @param  array<int, string>  $whatsappParams  paramètres du modèle WhatsApp, dans l'ordre
     */
    public function __construct(
        public string $type,
        public string $title,
        public string $body,
        public string $url,
        public array $whatsappParams = [],
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($notifiable->notify_email ?? true) {
            $channels[] = 'mail';
        }
        if (in_array($this->type, ['travail', 'lecon', 'cours'], true) && ($notifiable->whatsapp_opt_in ?? false) && WhatsApp::apiEnabled() && WhatsApp::normalize($notifiable->phone ?? null)) {
            $channels[] = WhatsAppChannel::class;
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => $this->type, 'title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title)
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line($this->body)
            ->action('Ouvrir sur LMS Pikine Nord', $this->url)
            ->line('Vous pouvez choisir vos alertes (e-mail, WhatsApp) dans votre profil.');
    }

    /** @return array{template: string, params: array<int, string>} */
    public function toWhatsApp(object $notifiable): array
    {
        $template = $this->type === 'cours' ? 'cours' : 'travail';

        return ['template' => config("lms.whatsapp.templates.{$template}"), 'params' => [$notifiable->name, ...$this->whatsappParams, $this->url]];
    }
}
