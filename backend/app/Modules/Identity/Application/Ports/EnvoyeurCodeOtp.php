<?php

namespace App\Modules\Identity\Application\Ports;

use App\Modules\Identity\Infrastructure\Models\Utilisateur;

interface EnvoyeurCodeOtp
{
    public function envoyer(Utilisateur $utilisateur, string $code): void;
}
