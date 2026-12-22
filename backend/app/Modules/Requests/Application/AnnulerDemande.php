<?php

namespace App\Modules\Requests\Application;

use App\Modules\Requests\Domain\DemandeDUnAutre;
use App\Modules\Requests\Domain\DemandeTerminee;
use App\Modules\Requests\Domain\StatutDemande;
use App\Modules\Requests\Infrastructure\Models\Demande;
use App\Modules\Requests\Infrastructure\Models\TransitionDemandeOffre;
use Illuminate\Support\Facades\DB;

readonly class AnnulerDemande
{
    public function executer(int $demandeId, int $demandeurId, ?string $motif): Demande
    {
        return DB::transaction(function () use ($demandeId, $demandeurId, $motif) {
            $demande = Demande::lockForUpdate()->findOrFail($demandeId);

            if ((int) $demande->demandeur_id !== $demandeurId) {
                throw new DemandeDUnAutre('Cette demande ne vous appartient pas.');
            }

            if (! in_array($demande->statut, [StatutDemande::Publiee, StatutDemande::Attribuee], true)) {
                throw new DemandeTerminee;
            }

            $ancienStatut = $demande->statut;
            $demande->statut = StatutDemande::Annulee;
            $demande->date_modification = now();
            $demande->date_cloture = now();
            $demande->motif_annulation = $motif;
            $demande->save();

            TransitionDemandeOffre::create([
                'demande_id' => $demande->id_demande,
                'offre_id' => null,
                'ancien_statut' => $ancienStatut->value,
                'nouveau_statut' => StatutDemande::Annulee->value,
                'acteur_id' => $demandeurId,
                'acteur_type' => 'CLIENT',
                'motif_code' => 'ANNULATION_CLIENT',
                'date_creation' => now(),
            ]);

            return $demande;
        });
    }
}
