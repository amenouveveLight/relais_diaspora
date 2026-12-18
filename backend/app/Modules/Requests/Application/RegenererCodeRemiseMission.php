<?php

namespace App\Modules\Requests\Application;

use App\Modules\Requests\Domain\ActeurMissionNonAutorise;
use App\Modules\Requests\Domain\CodeRemiseNonDisponible;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class RegenererCodeRemiseMission
{
    public function executer(int $missionId, int $clientId): string
    {
        return DB::transaction(function () use ($missionId, $clientId): string {
            $mission = Mission::query()->whereKey($missionId)->lockForUpdate()->firstOrFail();

            if ((int) $mission->client_id !== $clientId) {
                throw new ActeurMissionNonAutorise('Seul le client peut gérer le code de remise.');
            }

            if (! in_array($mission->statut, [StatutMission::EnRoute, StatutMission::Livree], true)) {
                throw new CodeRemiseNonDisponible('Le code de remise ne peut pas être régénéré dans cet état.');
            }

            if ($mission->code_remise_consomme_le !== null) {
                throw new CodeRemiseNonDisponible('Le code de remise a déjà été consommé.');
            }

            $code = (string) random_int(100000, 999999);
            $mission->code_remise_hash = Hash::make($code);
            $mission->date_modification = now();
            $mission->save();

            return $code;
        });
    }
}
