<?php

namespace App\Modules\Requests\Application;

use App\Modules\Moderation\Domain\AnalyseurTexteModeration;
use App\Modules\Moderation\Domain\DecisionModeration;
use App\Modules\Requests\Domain\DescriptionContientContact;
use App\Modules\Requests\Domain\StatutDemande;
use App\Modules\Requests\Infrastructure\Models\Demande;
use Illuminate\Support\Facades\DB;

final class PublierDemande
{
    public function __construct(private readonly AnalyseurTexteModeration $analyser) {}

    public function executer(DemandeAPublier $commande): Demande
    {
        $textes = [$commande->titre, $commande->description, $commande->lieu];
        foreach ($commande->lignes as $ligne) {
            $textes[] = $ligne['libelle'];
        }
        array_push($textes, ...$this->extraireTextes($commande->details));

        foreach ($textes as $texte) {
            $resultat = $this->analyser->executer($texte, $commande->demandeurId, 'DEMANDE_DESCRIPTION');

            if ($resultat->decision !== DecisionModeration::Autoriser) {
                throw new DescriptionContientContact(
                    'Le contenu de la demande contient des informations de contact non autorisées.'
                );
            }
        }

        return DB::transaction(function () use ($commande): Demande {
            $demande = new Demande([
                'type' => $commande->type,
                'titre' => $commande->titre,
                'description' => $commande->description,
                'lieu' => $commande->lieu,
                'budget_max' => $commande->budgetMax,
                'delai_souhaite' => $commande->delaiSouhaite,
                'details' => $commande->details,
                'adresse_precise' => $commande->adressePrecise,
            ]);
            $demande->demandeur_id = $commande->demandeurId;
            $demande->statut = StatutDemande::Publiee;
            $demande->save();

            foreach ($commande->lignes as $ligne) {
                $demande->lignes()->create($ligne);
            }

            return $demande->load('lignes');
        });
    }

    /**
     * @return list<string>
     */
    private function extraireTextes(mixed $valeur): array
    {
        if (is_string($valeur)) {
            return [$valeur];
        }

        if (! is_array($valeur)) {
            return [];
        }

        $textes = [];
        foreach ($valeur as $element) {
            array_push($textes, ...$this->extraireTextes($element));
        }

        return $textes;
    }
}
