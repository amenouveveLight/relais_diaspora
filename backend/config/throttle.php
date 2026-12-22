<?php

return [
    'paiement' => env('THROTTLE_PAIEMENT', '10,1'),
    'webhook' => env('THROTTLE_WEBHOOK', '60,1'),
    'appel' => env('THROTTLE_APPEL', '5,1'),
    'message' => env('THROTTLE_MESSAGE', '20,1'),
];
