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
