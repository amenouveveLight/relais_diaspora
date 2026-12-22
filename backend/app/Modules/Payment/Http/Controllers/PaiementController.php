<?php

namespace App\Modules\Payment\Http\Controllers;

use App\Modules\Identity\Domain\EmetteurOtp;
use App\Modules\Identity\Domain\FinaliteOtp;
use App\Modules\Payment\Application\ConfirmerPaiementAvecOtp;
use App\Modules\Payment\Application\InitierPaiement;
use App\Modules\Payment\Application\OuvrirLitige;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class PaiementController
{
    public function __construct(
        private readonly InitierPaiement $initierPaiement,
        private readonly ConfirmerPaiementAvecOtp $confirmerPaiement,
        private readonly OuvrirLitige $ouvrirLitige,
        private readonly EmetteurOtp $emettreOtp,
    ) {}

    public function initier(Request $request): JsonResponse
    {
        $request->validate([
            'mission_id' => 'required|integer|exists:missions,id_mission',
        ]);

        $user = Auth::user();
        $cleIdempotence = $request->header('Idempotency-Key');

        if (! $cleIdempotence) {
            return response()->json(['error' => 'Idempotency-Key header is required'], 400);
        }

        $paiement = $this->initierPaiement->executer(
            (int) $request->input('mission_id'),
            (int) $user->id_utilisateur,
            $cleIdempotence,
        );

        return response()->json([
            'id_paiement' => $paiement->id_paiement,
            'statut' => $paiement->statut->value,
            'montant_fcfa' => $paiement->montant_fcfa,
            'psp_transaction_id' => $paiement->psp_transaction_id,
        ], 201);
    }

    public function confirmer(Request $request, int $paiementId): JsonResponse
    {
        $request->validate([
            'code' => 'required|string',
        ]);

        $user = Auth::user();

        $paiement = $this->confirmerPaiement->executer(
            $paiementId,
            $request->input('code'),
            (int) $user->id_utilisateur,
        );

        return response()->json([
            'id_paiement' => $paiement->id_paiement,
            'statut' => $paiement->statut->value,
        ]);
    }

    public function demanderOtp(Request $request, int $paiementId): JsonResponse
    {
        $user = Auth::user();

        $this->emettreOtp->executer((int) $user->id_utilisateur, FinaliteOtp::ConfirmationPaiement);

        return response()->json(['message' => 'Code OTP envoyé']);
    }

    public function ouvrirLitige(Request $request, int $paiementId): JsonResponse
    {
        $request->validate([
            'motif' => 'nullable|string|max:500',
        ]);

        $litige = $this->ouvrirLitige->executer(
            $paiementId,
            $request->input('motif'),
        );

        return response()->json([
            'id_litige' => $litige->id_litige,
            'statut' => $litige->statut,
        ], 201);
    }
}
