<?php

namespace App\Modules\Requests\Infrastructure\Services;

use App\Modules\Requests\Domain\LecteurMission;
use App\Modules\Requests\Domain\MissionPayable;
use App\Modules\Requests\Infrastructure\Models\Mission;

final class LecteurMissionEloquent implements LecteurMission
{
    public function lire(int $missionId, bool $verrouiller = false): ?MissionPayable
    {
        $requete = Mission::query()->with('offre')->whereKey($missionId);

        if ($verrouiller) {
            $requete->lockForUpdate();
        }

        $mission = $requete->first();

        if ($mission === null) {
            return null;
        }

        return new MissionPayable(
            id: (int) $mission->id_mission,
            clientId: (int) $mission->client_id,
            intervenantId: (int) $mission->intervenant_id,
            statut: $mission->statut,
            montantOffre: (int) $mission->offre->montant,
        );
    }
}
