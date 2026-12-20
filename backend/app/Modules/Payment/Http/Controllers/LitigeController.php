<?php

namespace App\Modules\Payment\Http\Controllers;

use App\Modules\Payment\Application\ResoudreLitige;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class LitigeController
{
    public function __construct(
        private readonly ResoudreLitige $resoudreLitige,
    ) {}

    public function resoudre(Request $request, int $litigeId): JsonResponse
    {
        $request->validate([
            'decision' => 'required|in:VERSER,REMBOURSER',
            'motif' => 'required|string|max:500',
        ]);

        $user = Auth::user();

        $paiement = $this->resoudreLitige->executer(
            $litigeId,
            $request->input('decision'),
            (int) $user->id_utilisateur,
            $request->input('motif'),
        );

        return response()->json([
            'id_paiement' => $paiement->id_paiement,
            'statut' => $paiement->statut->value,
        ]);
    }
}
