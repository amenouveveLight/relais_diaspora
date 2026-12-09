<?php

namespace App\Modules\Requests\Application;

use App\Modules\Requests\Domain\OffreTerminee;
use App\Modules\Requests\Infrastructure\Models\Offre;
use App\Modules\Requests\Infrastructure\Models\TransitionDemandeOffre;
use Illuminate\Support\Facades\DB;

readonly class RetirerOffre
{
    public function executer(int $offreId, int $intervenantId, ?string $motif): Offre
    {
        return DB::transaction(function () use ($offreId, $intervenantId, $motif) {
            $offre = Offre::lockForUpdate()->findOrFail($offreId);

            if ($offre->intervenant_id !== $intervenantId) {
                throw new \Exception('Cette offre ne vous appartient pas.');
            }

            if ($offre->statut !== 'EN_ATTENTE' && $offre->statut !== 'RETENUE') {
                throw new OffreTerminee();
            }

            $ancienStatut = $offre->statut;
            $offre->statut = 'RETIREE';
            $offre->date_modification = now();
            $offre->date_cloture = now();
            $offre->motif_retrait = $motif;
            $offre->save();

            // Écrire la trace
            TransitionDemandeOffre::create([
                'demande_id' => null,
                'offre_id' => $offre->id_offre,
                'ancien_statut' => $ancienStatut,
                'nouveau_statut' => 'RETIREE',
                'acteur_id' => $intervenantId,
                'acteur_type' => 'INTERVENANT',
                'motif_code' => 'RETRAIT_INTERVENANT',
                'date_creation' => now(),
            ]);

            return $offre;
        });
    }
}
