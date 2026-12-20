<?php

namespace App\Modules\Requests\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Requests\Application\ChoisirOffre;
use App\Modules\Requests\Application\DeposerOffre;
use App\Modules\Requests\Application\OffreADeposer;
use App\Modules\Requests\Application\RetirerOffre;
use App\Modules\Requests\Domain\DemandeDUnAutre;
use App\Modules\Requests\Domain\DemandeFermee;
use App\Modules\Requests\Domain\DescriptionContientContact;
use App\Modules\Requests\Domain\IntervenantNonValide;
use App\Modules\Requests\Domain\MontantAuDessusDuBudget;
use App\Modules\Requests\Domain\OffreDejaDeposee;
use App\Modules\Requests\Domain\OffreIndisponible;
use App\Modules\Requests\Domain\OffreSurSaDemande;
use App\Modules\Requests\Domain\OffreTerminee;
use App\Modules\Requests\Http\Requests\DeposerOffreRequest;
use App\Modules\Requests\Http\Resources\OffreResource;
use App\Modules\Requests\Infrastructure\Models\Demande;
use App\Modules\Requests\Infrastructure\Models\Offre;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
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
        } catch (IntervenantNonValide|OffreSurSaDemande|DescriptionContientContact $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 403);
        } catch (DemandeFermee|OffreDejaDeposee $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 409);
        } catch (MontantAuDessusDuBudget $erreur) {
            throw ValidationException::withMessages(['montant' => [$erreur->getMessage()]]);
        }

        return (new OffreResource($offre))->response()->setStatusCode(201);
    }

    public function index(Request $request, Demande $demande): AnonymousResourceCollection|JsonResponse
    {
        if ((int) $demande->demandeur_id !== (int) $request->user()->getAuthIdentifier()) {
            return response()->json(['message' => 'Cette demande ne vous appartient pas.'], 403);
        }

        return OffreResource::collection(
            Offre::where('demande_id', $demande->id_demande)->orderBy('date_creation')->orderBy('id_offre')->get()
        );
    }

    public function accepter(Request $request, Offre $offre, ChoisirOffre $choisirOffre): JsonResponse
    {
        try {
            $retenue = $choisirOffre->executer(
                (int) $offre->id_offre,
                (int) $request->user()->getAuthIdentifier(),
            );
        } catch (DemandeDUnAutre $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 403);
        } catch (DemandeFermee|OffreIndisponible $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 409);
        }

        return (new OffreResource($retenue))->response();
    }

    public function retirer(Request $request, Offre $offre, RetirerOffre $retirer): JsonResponse
    {
        try {
            $offre = $retirer->executer(
                (int) $offre->id_offre,
                (int) $request->user()->getAuthIdentifier(),
                $request->input('motif')
            );

            return (new OffreResource($offre))->response();
        } catch (\Exception $e) {
            if ($e->getMessage() === 'Cette offre ne vous appartient pas.') {
                return response()->json(['message' => $e->getMessage()], 403);
            }
            throw $e;
        } catch (OffreTerminee) {
            return response()->json(['message' => 'Cette offre ne peut plus être retirée'], 409);
        }
    }
}
