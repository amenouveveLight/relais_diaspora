<?php

namespace App\Modules\Requests\Domain;

enum StatutMission: string
{
    case Attribuee = 'ATTRIBUEE';
    case EnCours = 'EN_COURS';
    case PreuveDeposee = 'PREUVE_DEPOSEE';
    case EnRoute = 'EN_ROUTE';
    case Livree = 'LIVREE';
    case Confirmee = 'CONFIRMEE';
    case Annulee = 'ANNULEE';
}
