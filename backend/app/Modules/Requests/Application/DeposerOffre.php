<?php

namespace App\Modules\Requests\Application;

use App\Modules\Moderation\Domain\AnalyseurTexteModeration;
use App\Modules\Moderation\Domain\DecisionModeration;
use App\Modules\Requests\Domain\AnnuaireIntervenants;
use App\Modules\Requests\Domain\DemandeFermee;
use App\Modules\Requests\Domain\DescriptionContientContact;
use App\Modules\Requests\Domain\IntervenantNonValide;
use App\Modules\Requests\Domain\MontantAuDessusDuBudget;
use App\Modules\Requests\Domain\OffreDejaDeposee;
use App\Modules\Requests\Domain\OffreSurSaDemande;
use App\Modules\Requests\Domain\RegleOffre;
use App\Modules\Requests\Domain\StatutDemande;
use App\Modules\Requests\Domain\StatutOffre;
use App\Modules\Requests\Infrastructure\Models\Demande;
use App\Modules\Requests\Infrastructure\Models\Offre;
use Illuminate\Support\Facades\DB;

final class DeposerOffre
{
    public function __construct(
        private readonly AnnuaireIntervenants $annuaire,
        private readonly AnalyseurTexteModeration $analyser,
    ) {}

    /**
     * @throws IntervenantNonValide
     * @throws DemandeFermee
     * @throws OffreSurSaDemande
     * @throws MontantAuDessusDuBudget
     * @throws OffreDejaDeposee
     * @throws DescriptionContientContact
     */
    public function executer(OffreADeposer $commande): Offre
    {
        if (! $this->annuaire->estValide($commande->intervenantId)) {
            throw new IntervenantNonValide;
        }

        $resultat = $this->analyser->executer(
            $commande->proposition,
            $commande->intervenantId,
            'OFFRE_PROPOSITION',
            $commande->demandeId,
        );

        if ($resultat->decision !== DecisionModeration::Autoriser) {
            throw new DescriptionContientContact(
                'La proposition de l\'offre contient des informations de contact non autorisées.'
            );
        }

        return DB::transaction(function () use ($commande): Offre {
            // Le verrou sérialise les offres concurrentes sur une même demande.
            $demande = Demande::whereKey($commande->demandeId)->lockForUpdate()->firstOrFail();

            if ($demande->statut !== StatutDemande::Publiee) {
                throw new DemandeFermee;
            }

            if ((int) $demande->demandeur_id === $commande->intervenantId) {
                throw new OffreSurSaDemande;
            }

            if (! RegleOffre::montantAutorise($demande->budget_max, $commande->montant)) {
                throw new MontantAuDessusDuBudget;
            }

            $dejaFaite = Offre::where('demande_id', $commande->demandeId)
                ->where('intervenant_id', $commande->intervenantId)
                ->exists();

            if ($dejaFaite) {
                throw new OffreDejaDeposee;
            }

            $offre = new Offre([
                'proposition' => $commande->proposition,
                'montant' => $commande->montant,
                'delai_jours' => $commande->delaiJours,
            ]);
            $offre->demande_id = $commande->demandeId;
            $offre->intervenant_id = $commande->intervenantId;
            $offre->statut = StatutOffre::EnAttente;
            $offre->save();

            return $offre;
        });
    }
}
