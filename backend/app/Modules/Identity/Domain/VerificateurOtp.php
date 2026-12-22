<?php

namespace App\Modules\Identity\Domain;

interface VerificateurOtp
{
    public function executer(int $utilisateurId, string $code, FinaliteOtp $finalite): void;
}
