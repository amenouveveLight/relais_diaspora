<?php

namespace App\Modules\Identity\Infrastructure\Notifications;

use App\Modules\Identity\Application\Ports\EnvoyeurCodeOtp;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\Log;

final class EnvoyeurOtpLog implements EnvoyeurCodeOtp
{
    public function envoyer(Utilisateur $utilisateur, string $code): void
    {
        // Provisoire : à remplacer par l'envoi réel (SMS, WhatsApp ou email).
        Log::info('OTP émis', [
            'utilisateur' => $utilisateur->id_utilisateur,
            'code' => $code,
        ]);
    }
}
