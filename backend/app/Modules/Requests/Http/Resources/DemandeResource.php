<?php

namespace App\Modules\Requests\Http\Resources;

use App\Modules\Requests\Infrastructure\Models\Demande;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Demande */
class DemandeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        // L'adresse précise est volontairement absente : elle sera réservée à l'intervenant retenu.
        return [
            'id_demande' => $this->id_demande,
            'type' => $this->type->value,
            'titre' => $this->titre,
            'description' => $this->description,
            'lieu' => $this->lieu,
            'budget_max' => $this->budget_max,
            'delai_souhaite' => $this->delai_souhaite?->toDateString(),
            'details' => $this->details,
            'statut' => $this->statut->value,
            'date_creation' => $this->date_creation->toIso8601String(),
            'lignes' => $this->whenLoaded('lignes', fn () => $this->lignes->map(fn ($ligne) => [
                'libelle' => $ligne->libelle,
                'quantite' => $ligne->quantite,
                'prix_max' => $ligne->prix_max,
            ])->all()),
        ];
    }
}
