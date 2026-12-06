<?php

namespace App\Modules\Identity\Domain;

enum EtatOtp
{
    case Valide;
    case Expire;
    case Epuise;
    case Consomme;

}
