<?php

namespace App\Modules\Identity\Domain;

interface EmetteurOtp
{
    public function executer(int $utilisateurId, FinaliteOtp $finalite): void;
}
