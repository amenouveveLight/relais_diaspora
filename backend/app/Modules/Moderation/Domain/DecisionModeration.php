<?php

namespace App\Modules\Moderation\Domain;

enum DecisionModeration: string
{
    case Autoriser = 'AUTORISER';
    case MasquerEtAvertir = 'MASQUER_ET_AVERTIR';
    case Alerter = 'ALERTER';
}
