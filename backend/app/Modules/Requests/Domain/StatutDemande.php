<?php

namespace App\Modules\Requests\Domain;

enum StatutDemande: string
{
    case Publiee = 'PUBLIEE';
    case Attribuee = 'ATTRIBUEE';
    case Annulee = 'ANNULEE';
}
