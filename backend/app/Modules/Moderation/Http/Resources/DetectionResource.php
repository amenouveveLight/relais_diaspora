<?php

namespace App\Modules\Moderation\Http\Resources;

use App\Modules\Moderation\Infrastructure\Models\Detection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Detection */
class DetectionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_detection,
            'utilisateur_id' => $this->utilisateur_id,
            'utilisateur_pseudonyme' => $this->when(
                array_key_exists('utilisateur_pseudonyme', $this->resource->getAttributes()),
                fn () => $this->resource->getAttribute('utilisateur_pseudonyme')
            ),
            'type_contenu' => $this->type_contenu,
            'contenu_id' => $this->contenu_id,
            'type_detection' => $this->type_detection,
            'score' => $this->score,
            'texte_original' => $this->texte_original,
            'texte_normalise' => $this->texte_normalise,
            'detections' => $this->detections,
            'decision' => $this->decision,
            'date_detection' => $this->date_detection?->toIso8601String(),
        ];
    }
}
