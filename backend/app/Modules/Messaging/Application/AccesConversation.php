<?php

namespace App\Modules\Messaging\Application;

use App\Modules\Requests\Domain\VerificateurParticipantConversation;

final class AccesConversation
{
    public function __construct(private readonly VerificateurParticipantConversation $verificateur) {}

    public function trouverPourParticipant(int $demandeId, int $utilisateurId): void
    {
        abort_unless($this->verificateur->peutParticiper($demandeId, $utilisateurId), 404);
    }
}
