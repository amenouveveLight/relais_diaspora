<?php

namespace App\Modules\Identity\Domain;

enum TypeIntervenant: string
{
    case Livreur = 'LIVREUR';
    case Prestataire = 'PRESTATAIRE';
    case Gardien = 'GARDIEN';
}
