<?php

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Utilisateur */
class UtilisateurPriveResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_utilisateur,
            'nom' => $this->nom,
            'pseudonyme' => $this->pseudonyme,
            'email' => $this->email,
            'telephone' => $this->telephone,
            'role' => $this->role->value,
            'statut' => $this->statut->value,
            'validation_intervenant' => $this->whenLoaded(
                'profilIntervenant',
                fn () => $this->profilIntervenant?->statut_validation?->value
            ),
        ];
    }
}
