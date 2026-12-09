<?php

namespace App\Modules\Requests\Domain;

use Exception;

class OffreTerminee extends Exception
{
    public function __construct()
    {
        parent::__construct('Cette offre ne peut plus être modifiée.');
    }
}
