<?php

namespace App\Modules\Requests\Domain;

use Exception;

class DemandeTerminee extends Exception
{
    public function __construct()
    {
        parent::__construct('Cette demande ne peut plus être modifiée.');
    }
}
