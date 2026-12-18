<?php

namespace App\Modules\Requests\Infrastructure\Services;

use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Domain\VerificateurParticipantConversation;
use App\Modules\Requests\Infrastructure\Models\Mission;

final class VerificateurParticipantConversationEloquent implements VerificateurParticipantConversation
{
    public function peutParticiper(int $demandeId, int $utilisateurId): bool
    {
        $mission = Mission::query()->where('demande_id', $demandeId)->first();

        if ($mission === null || ! in_array($mission->statut, [
            StatutMission::Attribuee,
            StatutMission::EnCours,
            StatutMission::PreuveDeposee,
            StatutMission::EnRoute,
            StatutMission::Livree,
        ], true)) {
            return false;
        }

        return (int) $mission->client_id === $utilisateurId
            || (int) $mission->intervenant_id === $utilisateurId;
    }
}
