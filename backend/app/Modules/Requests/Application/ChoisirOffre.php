<?php

namespace App\Modules\Requests\Application;

use App\Modules\Requests\Domain\DemandeDUnAutre;
use App\Modules\Requests\Domain\DemandeFermee;
use App\Modules\Requests\Domain\OffreIndisponible;
use App\Modules\Requests\Domain\StatutDemande;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Domain\StatutOffre;
use App\Modules\Requests\Infrastructure\Models\Demande;
use App\Modules\Requests\Infrastructure\Models\EtapeMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use App\Modules\Requests\Infrastructure\Models\Offre;
use Illuminate\Support\Facades\DB;

final class ChoisirOffre
{
    /**
     * @throws DemandeDUnAutre
     * @throws DemandeFermee
     * @throws OffreIndisponible
     */
    public function executer(int $offreId, int $clientId): Offre
    {
        return DB::transaction(function () use ($offreId, $clientId): Offre {
            $offre = Offre::whereKey($offreId)->firstOrFail();

            // On verrouille la demande, pas l'offre : deux clients concurrents se sérialisent ici.
            $demande = Demande::whereKey($offre->demande_id)->lockForUpdate()->firstOrFail();

            if ((int) $demande->demandeur_id !== $clientId) {
                throw new DemandeDUnAutre;
            }

            if ($demande->statut !== StatutDemande::Publiee) {
                throw new DemandeFermee;
            }

            $offre->refresh();

            if ($offre->statut !== StatutOffre::EnAttente) {
                throw new OffreIndisponible;
            }

            Offre::where('demande_id', $demande->id_demande)
                ->where('id_offre', '!=', $offre->id_offre)
                ->where('statut', StatutOffre::EnAttente->value)
                ->update(['statut' => StatutOffre::Refusee->value]);

            $offre->statut = StatutOffre::Retenue;
            $offre->save();

            $demande->statut = StatutDemande::Attribuee;
            $demande->save();

            $mission = Mission::query()->create([
                'demande_id' => $demande->id_demande,
                'offre_id' => $offre->id_offre,
                'client_id' => $demande->demandeur_id,
                'intervenant_id' => $offre->intervenant_id,
                'statut' => StatutMission::Attribuee,
            ]);
            EtapeMission::query()->create([
                'mission_id' => $mission->id_mission,
                'acteur_id' => $clientId,
                'statut' => StatutMission::Attribuee,
                'description' => 'Mission créée après acceptation de l’offre.',
            ]);

            return $offre;
        });
    }
}
