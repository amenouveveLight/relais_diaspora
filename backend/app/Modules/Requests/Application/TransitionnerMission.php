<?php

namespace App\Modules\Requests\Application;

use App\Modules\Identity\Domain\Role;
use App\Modules\Requests\Domain\ActeurMissionNonAutorise;
use App\Modules\Requests\Domain\CodeRemiseInvalide;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Domain\TransitionMission;
use App\Modules\Requests\Domain\TransitionMissionInvalide;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class TransitionnerMission
{
    public function executer(
        int $missionId,
        StatutMission $nouveauStatut,
        int $acteurId,
        Role $role,
        ?string $description = null,
        ?string $codeRemise = null,
    ): Mission {
        return DB::transaction(function () use ($missionId, $nouveauStatut, $acteurId, $role, $description, $codeRemise): Mission {
            $mission = Mission::query()->whereKey($missionId)->lockForUpdate()->firstOrFail();

            $this->verifierActeur($mission, $nouveauStatut, $acteurId, $role);

            if (! TransitionMission::estTransitionValide($mission->statut, $nouveauStatut)) {
                throw new TransitionMissionInvalide(
                    "Transition de {$mission->statut->value} vers {$nouveauStatut->value} non autorisée."
                );
            }

            if ($nouveauStatut === StatutMission::Confirmee) {
                if (
                    $codeRemise === null
                    || $mission->code_remise_hash === null
                    || $mission->code_remise_consomme_le !== null
                    || ! Hash::check($codeRemise, $mission->code_remise_hash)
                ) {
                    throw new CodeRemiseInvalide('Le code de remise est invalide ou déjà utilisé.');
                }

                $mission->code_remise_consomme_le = now();
            }

            if ($nouveauStatut === StatutMission::EnCours) {
                $mission->date_debut = now();
            }

            if (in_array($nouveauStatut, [StatutMission::Confirmee, StatutMission::Annulee], true)) {
                $mission->date_cloture = now();
            }

            $mission->statut = $nouveauStatut;
            $mission->date_modification = now();
            $mission->save();
            $mission->etapes()->create([
                'acteur_id' => $acteurId,
                'statut' => $nouveauStatut,
                'description' => $description,
            ]);

            return $mission->load('etapes');
        });
    }

    private function verifierActeur(Mission $mission, StatutMission $nouveauStatut, int $acteurId, Role $role): void
    {
        if ($nouveauStatut === StatutMission::Annulee) {
            $estParticipant = ($role === Role::Client && (int) $mission->client_id === $acteurId)
                || ($role === Role::Intervenant && (int) $mission->intervenant_id === $acteurId);
        } elseif ($nouveauStatut === StatutMission::Confirmee) {
            $estParticipant = $role === Role::Client && (int) $mission->client_id === $acteurId;
        } else {
            $estParticipant = $role === Role::Intervenant && (int) $mission->intervenant_id === $acteurId;
        }

        if (! $estParticipant) {
            throw new ActeurMissionNonAutorise('Vous ne pouvez pas effectuer cette action sur cette mission.');
        }
    }
}
