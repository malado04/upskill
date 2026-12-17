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
];
