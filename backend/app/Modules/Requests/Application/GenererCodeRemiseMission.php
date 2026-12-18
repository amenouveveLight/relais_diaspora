<?php

namespace App\Modules\Requests\Application;

use App\Modules\Requests\Domain\ActeurMissionNonAutorise;
use App\Modules\Requests\Domain\CodeRemiseNonDisponible;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class GenererCodeRemiseMission
{
    /** @return array{code: string|null, deja_genere: bool, consomme: bool} */
    public function executer(int $missionId, int $clientId): array
    {
        return DB::transaction(function () use ($missionId, $clientId): array {
            $mission = Mission::query()->whereKey($missionId)->lockForUpdate()->firstOrFail();
            $this->verifierClient($mission, $clientId);
            $this->verifierMissionOuverte($mission);

            if ($mission->code_remise_hash !== null) {
                return [
                    'code' => null,
                    'deja_genere' => true,
                    'consomme' => $mission->code_remise_consomme_le !== null,
                ];
            }

            $code = (string) random_int(100000, 999999);
            $mission->code_remise_hash = Hash::make($code);
            $mission->date_modification = now();
            $mission->save();

            return ['code' => $code, 'deja_genere' => false, 'consomme' => false];
        });
    }

    private function verifierClient(Mission $mission, int $clientId): void
    {
        if ((int) $mission->client_id !== $clientId) {
            throw new ActeurMissionNonAutorise('Seul le client peut gérer le code de remise.');
        }
    }

    private function verifierMissionOuverte(Mission $mission): void
    {
        if (! in_array($mission->statut, [StatutMission::EnRoute, StatutMission::Livree], true)) {
            throw new CodeRemiseNonDisponible('Le code de remise est disponible lorsque la mission est en route ou livrée.');
        }

        if ($mission->code_remise_consomme_le !== null) {
            throw new CodeRemiseNonDisponible('Le code de remise a déjà été consommé.');
        }
    }
}
