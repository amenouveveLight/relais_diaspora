<?php

namespace App\Modules\Requests\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Requests\Application\AnnulerDemande;
use App\Modules\Requests\Application\DemandeAPublier;
use App\Modules\Requests\Application\PeutVoirAdressePrecise;
use App\Modules\Requests\Application\PublierDemande;
use App\Modules\Requests\Domain\DemandeDUnAutre;
use App\Modules\Requests\Domain\DemandeTerminee;
use App\Modules\Requests\Domain\DescriptionContientContact;
use App\Modules\Requests\Domain\StatutDemande;
use App\Modules\Requests\Domain\TypeDemande;
use App\Modules\Requests\Http\Requests\PublierDemandeRequest;
use App\Modules\Requests\Http\Resources\DemandeResource;
use App\Modules\Requests\Infrastructure\Models\Demande;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DemandeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $type = $request->enum('type', TypeDemande::class);

        $demandes = Demande::query()
            ->where('statut', StatutDemande::Publiee->value)
            ->when($type, fn ($requete) => $requete->where('type', $type->value))
            ->with('lignes')
            ->orderByDesc('date_creation')
            ->orderByDesc('id_demande')
            ->paginate(15)
            ->withQueryString();

        return DemandeResource::collection($demandes);
    }

    public function store(PublierDemandeRequest $request, PublierDemande $publierDemande): JsonResponse
    {
        $donnees = $request->validated();

        try {
            $demande = $publierDemande->executer(new DemandeAPublier(
                demandeurId: (int) $request->user()->getAuthIdentifier(),
                type: TypeDemande::from($donnees['type']),
                titre: $donnees['titre'],
                description: $donnees['description'],
                lieu: $donnees['lieu'],
                budgetMax: isset($donnees['budget_max']) ? (int) $donnees['budget_max'] : null,
                delaiSouhaite: $donnees['delai_souhaite'] ?? null,
                details: $donnees['details'] ?? null,
                adressePrecise: $donnees['adresse_precise'] ?? null,
                lignes: array_map(fn (array $ligne) => [
                    'libelle' => $ligne['libelle'],
                    'quantite' => (int) $ligne['quantite'],
                    'prix_max' => isset($ligne['prix_max']) ? (int) $ligne['prix_max'] : null,
                ], $donnees['lignes'] ?? []),
            ));

            return (new DemandeResource($demande))->response()->setStatusCode(201);
        } catch (DescriptionContientContact $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function show(Request $request, Demande $demande, PeutVoirAdressePrecise $peutVoir): JsonResponse
    {
        $demande->load('lignes');
        $donnees = (new DemandeResource($demande))->resolve($request);

        if ($peutVoir->pour((int) $request->user()->getAuthIdentifier(), $demande)) {
            $donnees['adresse_precise'] = $demande->adresse_precise;
        }

        return response()->json(['data' => $donnees]);
    }

    public function annuler(Request $request, Demande $demande, AnnulerDemande $annuler): JsonResponse
    {
        try {
            $demande = $annuler->executer(
                (int) $demande->id_demande,
                (int) $request->user()->getAuthIdentifier(),
                $request->input('motif')
            );

            return (new DemandeResource($demande))->response();
        } catch (DescriptionContientContact $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (DemandeDUnAutre $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (DemandeTerminee $e) {
            return response()->json(['message' => 'Cette demande ne peut plus être annulée'], 409);
        }
    }
}
