<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\DeciderValidationIntervenant;
use App\Modules\Identity\Domain\DecisionDejaPrise;
use App\Modules\Identity\Http\Requests\DecisionValidationRequest;
use App\Modules\Identity\Infrastructure\Models\ProfilIntervenant;
use Illuminate\Http\JsonResponse;

final class ValidationIntervenantController
{
    public function decider(
        DecisionValidationRequest $request,
        ProfilIntervenant $profil,
        DeciderValidationIntervenant $decider,
    ): JsonResponse {
        try {
            $resultat = $decider->executer($profil, $request->user(), $request->decision());
        } catch (DecisionDejaPrise $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json([
            'id_profil' => $resultat->getKey(),
            'statut_validation' => $resultat->statut_validation->value,
            'valide_le' => $resultat->valide_le?->toIso8601String(),
        ]);
    }
}
