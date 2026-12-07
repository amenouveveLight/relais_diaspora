<?php

namespace App\Modules\Requests\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Requests\Application\DeposerOffre;
use App\Modules\Requests\Application\OffreADeposer;
use App\Modules\Requests\Domain\DemandeFermee;
use App\Modules\Requests\Domain\IntervenantNonValide;
use App\Modules\Requests\Domain\MontantAuDessusDuBudget;
use App\Modules\Requests\Domain\OffreDejaDeposee;
use App\Modules\Requests\Domain\OffreSurSaDemande;
use App\Modules\Requests\Http\Requests\DeposerOffreRequest;
use App\Modules\Requests\Http\Resources\OffreResource;
use App\Modules\Requests\Infrastructure\Models\Demande;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class OffreController extends Controller
{
    public function store(DeposerOffreRequest $request, Demande $demande, DeposerOffre $deposerOffre): JsonResponse
    {
        $donnees = $request->validated();

        try {
            $offre = $deposerOffre->executer(new OffreADeposer(
                demandeId: (int) $demande->id_demande,
                intervenantId: (int) $request->user()->getAuthIdentifier(),
                proposition: $donnees['proposition'],
                montant: (int) $donnees['montant'],
                delaiJours: (int) $donnees['delai_jours'],
            ));
        } catch (IntervenantNonValide|OffreSurSaDemande $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 403);
        } catch (DemandeFermee|OffreDejaDeposee $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 409);
        } catch (MontantAuDessusDuBudget $erreur) {
            throw ValidationException::withMessages(['montant' => [$erreur->getMessage()]]);
        }

        return (new OffreResource($offre))->response()->setStatusCode(201);
    }
}
