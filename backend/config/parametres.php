<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Paramètres du système
    |--------------------------------------------------------------------------
    |
    | Configuration des paramètres métier du système Relais Diaspora.
    |
    */

    // Nombre maximum de tentatives OTP pour une finalité donnée
    'otp_tentatives_max' => env('OTP_TENTATIVES_MAX', 3),

    // Durée de validité d'un code OTP en minutes
    'otp_duree_minutes' => env('OTP_DUREE_MINUTES', 5),

    // Délai en heures après lequel un litige peut être ouvert automatiquement
    // quand le versement n'est pas confirmé
    'delai_litige_heures' => env('DELAI_LITIGE_HEURES', 48),

    // Tolérance en secondes pour la validation de l'horodatage des webhooks
    'tolerance_webhook_secondes' => env('TOLERANCE_WEBHOOK_SECONDES', 300),

    // Secret pour la signature HMAC des webhooks PSP
    'psp_webhook_secret' => env('PSP_WEBHOOK_SECRET', 'default_secret_for_development'),
];
