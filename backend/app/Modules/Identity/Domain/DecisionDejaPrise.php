<?php

namespace App\Modules\Identity\Domain;

use RuntimeException;

final class DecisionDejaPrise extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('La décision sur ce profil a déjà été prise.');
    }
}
