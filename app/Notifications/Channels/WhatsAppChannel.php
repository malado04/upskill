<?php

namespace App\Notifications\Channels;

use App\Support\WhatsApp;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Envoie un message modèle (« template ») par la Cloud API de WhatsApp.
 * Une alerte qui échoue est notée dans le journal sans bloquer les autres canaux.
 */
class WhatsAppChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $phone = WhatsApp::normalize($notifiable->phone ?? null);
        if (! WhatsApp::apiEnabled() || ! $phone || ! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        ['template' => $template, 'params' => $params] = $notification->toWhatsApp($notifiable);
        $config = config('lms.whatsapp');

        $response = Http::withToken($config['token'])->timeout(15)
            ->post("https://graph.facebook.com/{$config['graph_version']}/{$config['phone_number_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'template',
                'template' => [
                    'name' => $template,
                    'language' => ['code' => $config['language']],
                    'components' => [[
                        'type' => 'body',
                        // Un paramètre de modèle ne peut pas contenir de retour à la ligne.
                        'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => mb_strimwidth(preg_replace('/\s+/', ' ', (string) $p), 0, 200, '…')], $params),
                    ]],
                ],
            ]);

        if ($response->failed()) {
            Log::warning('Alerte WhatsApp non envoyée', ['user' => $notifiable->id ?? null, 'status' => $response->status(), 'error' => $response->json('error.message')]);
        }
    }
}
