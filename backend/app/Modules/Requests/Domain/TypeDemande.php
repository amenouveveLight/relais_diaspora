<?php

namespace App\Modules\Requests\Domain;

enum TypeDemande: string
{
    case Course = 'COURSE';
    case Service = 'SERVICE';
    case Maison = 'MAISON';
    case Construction = 'CONSTRUCTION';
}
