<?php

namespace App\Modules\Requests\Application;

use App\Modules\Requests\Domain\OffreDUnAutre;
use App\Modules\Requests\Domain\OffreTerminee;
use App\Modules\Requests\Domain\StatutDemande;
use App\Modules\Requests\Domain\StatutOffre;
use App\Modules\Requests\Infrastructure\Models\Demande;
use App\Modules\Requests\Infrastructure\Models\Offre;
use App\Modules\Requests\Infrastructure\Models\TransitionDemandeOffre;
use Illuminate\Support\Facades\DB;

readonly class RetirerOffre
{
    public function executer(int $offreId, int $intervenantId, ?string $motif): Offre
    {
        return DB::transaction(function () use ($offreId, $intervenantId, $motif): Offre {
            $demandeId = Offre::query()->whereKey($offreId)->value('demande_id');
            $demande = Demande::query()->lockForUpdate()->findOrFail($demandeId);
            $offre = Offre::lockForUpdate()->findOrFail($offreId);

            if ((int) $offre->intervenant_id !== $intervenantId) {
                throw new OffreDUnAutre('Cette offre ne vous appartient pas.');
            }

            if (! in_array($offre->statut, [StatutOffre::EnAttente, StatutOffre::Retenue], true)) {
                throw new OffreTerminee;
            }

            $ancienStatut = $offre->statut;
            $offre->statut = StatutOffre::Retiree;
            $offre->date_modification = now();
            $offre->date_cloture = now();
            $offre->motif_retrait = $motif;
            $offre->save();

            // Écrire la trace
            TransitionDemandeOffre::create([
                'demande_id' => null,
                'offre_id' => $offre->id_offre,
                'ancien_statut' => $ancienStatut->value,
                'nouveau_statut' => StatutOffre::Retiree->value,
                'acteur_id' => $intervenantId,
                'acteur_type' => 'INTERVENANT',
                'motif_code' => 'RETRAIT_INTERVENANT',
                'date_creation' => now(),
            ]);

            if ($ancienStatut === StatutOffre::Retenue) {
                $demande->statut = StatutDemande::Publiee;
                $demande->date_modification = now();
                $demande->save();

                TransitionDemandeOffre::create([
                    'demande_id' => $demande->id_demande,
                    'offre_id' => null,
                    'ancien_statut' => StatutDemande::Attribuee->value,
                    'nouveau_statut' => StatutDemande::Publiee->value,
                    'acteur_id' => $intervenantId,
                    'acteur_type' => 'INTERVENANT',
                    'motif_code' => 'RETRAIT_INTERVENANT',
                    'date_creation' => now(),
                ]);
            }

            return $offre;
        });
    }
}
