<?php

namespace App\Support;

/**
 * Liens de partage WhatsApp (wa.me).
 * Le message part du téléphone de la personne qui clique, depuis son propre
 * compte WhatsApp : aucun abonnement ni API payante n'est nécessaire.
 */
class WhatsApp
{
    /**
     * Met un numéro au format international sans « + » (ex. 221771234567).
     * Un numéro local à 9 chiffres reçoit l'indicatif du pays par défaut.
     */
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $raw = trim($raw);
        $digits = preg_replace('/\D+/', '', $raw);

        if (str_starts_with($raw, '+')) {
            // déjà international
        } elseif (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 9) {
            $digits = config('lms.whatsapp_country', '221').$digits;
        }

        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : null;
    }

    /** Lien qui ouvre WhatsApp avec le message prêt, vers un numéro ou vers le choix du contact. */
    public static function link(?string $phone, string $text): string
    {
        $base = $phone ? 'https://wa.me/'.$phone : 'https://wa.me/';

        return $base.'?text='.rawurlencode($text);
    }

    /** Affichage lisible : +221 77 123 45 67. */
    public static function display(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }
        $country = config('lms.whatsapp_country', '221');
        if (str_starts_with($phone, $country) && strlen($phone) === strlen($country) + 9) {
            $local = substr($phone, strlen($country));

            return '+'.$country.' '.substr($local, 0, 2).' '.substr($local, 2, 3).' '.substr($local, 5, 2).' '.substr($local, 7, 2);
        }

        return '+'.$phone;
    }

    /** Les alertes automatiques ne partent que si les clés de la Cloud API sont dans .env. */
    public static function apiEnabled(): bool
    {
        return filled(config('lms.whatsapp.token')) && filled(config('lms.whatsapp.phone_number_id'));
    }
}
