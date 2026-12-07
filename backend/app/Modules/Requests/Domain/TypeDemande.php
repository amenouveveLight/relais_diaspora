<?php

namespace App\Modules\Requests\Domain;

enum TypeDemande: string
{
    case Course = 'COURSE';
    case Service = 'SERVICE';
    case Maison = 'MAISON';
    case Construction = 'CONSTRUCTION';

    /** Une course doit porter un budget plafond. */
    public function exigeBudget(): bool
    {
        return $this === self::Course;
    }
}
