<?php

namespace App\Modules\Requests\Http\Resources;

use App\Modules\Requests\Infrastructure\Models\Offre;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Offre */
class OffreResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id_offre' => $this->id_offre,
            'demande_id' => $this->demande_id,
            'intervenant_id' => $this->intervenant_id,
            'proposition' => $this->proposition,
            'montant' => $this->montant,
            'delai_jours' => $this->delai_jours,
            'statut' => $this->statut->value,
            'date_creation' => $this->date_creation->toIso8601String(),
        ];
    }
}
