<?php

namespace App\Modules\Requests\Application;

use App\Modules\Requests\Domain\StatutDemande;
use App\Modules\Requests\Infrastructure\Models\Demande;
use Illuminate\Support\Facades\DB;

final class PublierDemande
{
    public function executer(DemandeAPublier $commande): Demande
    {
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
}
