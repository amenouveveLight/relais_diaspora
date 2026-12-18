<?php

namespace App\Modules\Requests\Domain;

interface VerificateurParticipantConversation
{
    /**
     * Vérifie que la demande est dans un état permettant la conversation
     * et que l'utilisateur en est le demandeur ou l'intervenant retenu.
     */
    public function peutParticiper(int $demandeId, int $utilisateurId): bool;
}
