<?php

return [
    /*
    | Coordonnées affichées dans le pied de page du site public.
    */
    'contact' => [
        'address' => env('LMS_CONTACT_ADDRESS', '[ADRESSE DE LA MAIRIE]'),
        'phone' => env('LMS_CONTACT_PHONE', '[TÉLÉPHONE]'),
        'email' => env('LMS_CONTACT_EMAIL', '[E-MAIL]'),
    ],

    /*
    | Indicatif ajouté aux numéros WhatsApp saisis sans indicatif (221 = Sénégal).
    */
    /*
    | Classe en visio (Jitsi Meet, logiciel libre et gratuit).
    | Vide : serveur public meet.jit.si, gratuit, la visio s'ouvre dans un nouvel onglet.
    | Rempli avec le nom du serveur Jitsi de la mairie (ex. visio.mairie.sn) : la visio s'affiche dans la page.
    */
    'visio' => [
        'domain' => env('LMS_VISIO_DOMAIN'),
    ],

    'whatsapp_country' => env('LMS_WHATSAPP_COUNTRY', '221'),

    /*
    | Alertes WhatsApp automatiques (WhatsApp Business Platform, Cloud API de Meta).
    | Inactives tant que WHATSAPP_TOKEN et WHATSAPP_PHONE_NUMBER_ID sont vides.
    | Chaque message est payant (tarif « utilitaire » de Meta) et part d'un modèle approuvé par Meta.
    | Seules les personnes qui ont accepté les alertes WhatsApp dans leur profil les reçoivent.
    */
    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v23.0'),
        'language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'fr'),
        'templates' => [
            'travail' => env('WHATSAPP_TEMPLATE_TRAVAIL', 'nouveau_travail'),
            'cours' => env('WHATSAPP_TEMPLATE_COURS', 'nouveau_cours'),
        ],
    ],

    /*
    | Assistant IA (Claude, d'Anthropic) pour générer QCM, sujets d'examen, TD et résumés.
    | La clé se crée sur https://platform.claude.com ; elle reste dans .env, jamais dans le dépôt.
    | Prix en dollars par million de tokens, pour suivre la dépense dans l'administration.
    */
    'ai' => [
        'enabled' => env('LMS_AI_ENABLED', true),
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('LMS_AI_MODEL', 'claude-opus-5-5'),
        'price_input' => env('LMS_AI_PRICE_INPUT', 4.0),
        'price_output' => env('LMS_AI_PRICE_OUTPUT', 20.0),
        'monthly_budget_usd' => env('LMS_AI_MONTHLY_BUDGET_USD', 20),
    ],
];
