<?php

namespace App\Modules\Identity\Domain;

enum StatutUtilisateur: string
{
    case Actif = 'ACTIF';
    case EnAttente = 'EN_ATTENTE';
    case Restreint = 'RESTREINT';
    case Supprime = 'SUPPRIME';

}
