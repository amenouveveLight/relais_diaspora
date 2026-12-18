<?php

namespace App\Modules\Moderation\Http\Resources;

use App\Modules\Moderation\Infrastructure\Models\RecidiveUtilisateur;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RecidiveUtilisateur */
class RecidiveResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_recedive,
            'utilisateur_id' => $this->utilisateur_id,
            'utilisateur_pseudonyme' => $this->when(
                array_key_exists('utilisateur_pseudonyme', $this->resource->getAttributes()),
                fn () => $this->resource->getAttribute('utilisateur_pseudonyme')
            ),
            'compteur_detections' => $this->compteur_detections,
            'derniere_detection' => $this->derniere_detection?->toIso8601String(),
            'restreint' => $this->restreint,
            'date_restriction' => $this->date_restriction?->toIso8601String(),
            'restreint_par' => $this->restreint_par,
        ];
    }
}
