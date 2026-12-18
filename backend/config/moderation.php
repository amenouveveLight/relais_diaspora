<?php

return [
    'recidive' => [
        'seuil' => (int) env('MODERATION_RECIDIVE_SEUIL', 3),
        'fenetre_jours' => (int) env('MODERATION_RECIDIVE_FENETRE_JOURS', 7),
    ],
];
