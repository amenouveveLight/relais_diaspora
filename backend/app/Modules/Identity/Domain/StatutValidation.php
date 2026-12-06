<?php

namespace App\Modules\Identity\Domain;

enum StatutValidation: string
{
    case EnAttente = 'EN_ATTENTE';
    case Valide = 'VALIDE';
    case Refuse = 'REFUSE';
}
