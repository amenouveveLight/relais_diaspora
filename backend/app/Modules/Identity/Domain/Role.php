<?php

namespace App\Modules\Identity\Domain;

enum Role: string
{
    case Client = 'CLIENT';
    case Intervenant = 'INTERVENANT';
    case Responsable = 'RESPONSABLE';
    case Administrateur = 'ADMINISTRATEUR';
}
