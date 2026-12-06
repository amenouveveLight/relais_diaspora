<?php

namespace App\Modules\Identity\Domain;

enum StatutUtilisateur: string
{
    case Actif = 'ACTIF';
    case Inactif = 'INACTIF';
    case Restreint = 'RESTREINT';
    case Supprime = 'SUPPRIME';
}
