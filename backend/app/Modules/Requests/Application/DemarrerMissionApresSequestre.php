<?php

namespace App\Modules\Requests\Application;

use App\Modules\Payment\Domain\FondsSequestres;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;

final class DemarrerMissionApresSequestre
{
    public function handle(FondsSequestres $evenement): void
    {
        $mission = Mission::query()->whereKey($evenement->missionId)->lockForUpdate()->firstOrFail();
        $mission->statut = StatutMission::EnCours;
        $mission->date_debut = now();
        $mission->save();
    }
}
