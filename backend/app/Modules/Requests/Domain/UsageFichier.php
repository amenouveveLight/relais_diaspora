<?php

namespace App\Modules\Requests\Domain;

enum UsageFichier: string
{
    case Preuve = 'PREUVE';
    case Devis = 'DEVIS';
    case Piece = 'PIECE';
    case Recpu = 'RECEPU';
}
