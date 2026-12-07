<?php

namespace App\Modules\Requests\Domain;

enum StatutOffre: string
{
    case EnAttente = 'EN_ATTENTE';
    case Retenue = 'RETENUE';
    case Refusee = 'REFUSEE';
    case Retiree = 'RETIREE';
}
