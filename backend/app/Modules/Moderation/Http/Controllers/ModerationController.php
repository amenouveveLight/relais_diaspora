<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Domain\GestionUtilisateurModeration;
use App\Modules\Moderation\Http\Resources\DetectionResource;
use App\Modules\Moderation\Http\Resources\RecidiveResource;
use App\Modules\Moderation\Infrastructure\Models\Detection;
use App\Modules\Moderation\Infrastructure\Models\RecidiveUtilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

final class ModerationController extends Controller
{
    public function __construct(private readonly GestionUtilisateurModeration $utilisateurs) {}

    public function indexDetections(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'utilisateur_id' => ['nullable', 'integer'],
            'decision' => ['nullable', 'in:AUTORISER,MASQUER_ET_AVERTIR,ALERTER'],
            'type_detection' => ['nullable', 'in:TELEPHONE,EMAIL,RESEAU_SOCIAL,CONTACT_RESPONSABLE,CONTOURNEMENT,DEMANDE_CONTACT'],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
        ]);

        $query = Detection::query();

        if ($request->has('utilisateur_id')) {
            $query->where('utilisateur_id', $request->input('utilisateur_id'));
        }

        if ($request->has('decision')) {
            $query->where('decision', $request->input('decision'));
        }

        if ($request->has('type_detection')) {
            $query->where('type_detection', $request->input('type_detection'));
        }

        if ($request->has('date_debut')) {
            $query->where('date_detection', '>=', $request->input('date_debut'));
        }

        if ($request->has('date_fin')) {
            $query->where('date_detection', '<=', $request->input('date_fin'));
        }

        $detections = $query
            ->orderByDesc('date_detection')
            ->paginate(50)
            ->withQueryString();

        $collection = $detections->getCollection();
        $pseudonymes = $this->utilisateurs->pseudonymes(
            $collection->pluck('utilisateur_id')->map(fn ($id): int => (int) $id)->all()
        );
        $collection->each(fn (Detection $detection) => $detection->setAttribute(
            'utilisateur_pseudonyme',
            $pseudonymes[(int) $detection->utilisateur_id] ?? null
        ));

        return DetectionResource::collection($detections);
    }

    public function indexRestrictions(Request $request): AnonymousResourceCollection
    {
        $query = RecidiveUtilisateur::query()->where('restreint', true);

        if ($request->has('date_debut')) {
            $query->where('date_restriction', '>=', $request->input('date_debut'));
        }

        if ($request->has('date_fin')) {
            $query->where('date_restriction', '<=', $request->input('date_fin'));
        }

        $restrictions = $query
            ->orderByDesc('date_restriction')
            ->paginate(50)
            ->withQueryString();

        $collection = $restrictions->getCollection();
        $pseudonymes = $this->utilisateurs->pseudonymes(
            $collection->pluck('utilisateur_id')->map(fn ($id): int => (int) $id)->all()
        );
        $collection->each(fn (RecidiveUtilisateur $recidive) => $recidive->setAttribute(
            'utilisateur_pseudonyme',
            $pseudonymes[(int) $recidive->utilisateur_id] ?? null
        ));

        return RecidiveResource::collection($restrictions);
    }

    public function leverRestriction(Request $request, int $utilisateurId): JsonResponse
    {
        return DB::transaction(function () use ($request, $utilisateurId): JsonResponse {
            $recidive = RecidiveUtilisateur::where('utilisateur_id', $utilisateurId)->firstOrFail();

            if (! $recidive->restreint) {
                return response()->json(['message' => 'Le compte n\'est pas restreint'], 400);
            }

            $recidive->restreint = false;
            $recidive->date_restriction = null;
            $recidive->restreint_par = (int) $request->user()->getAuthIdentifier();
            $recidive->compteur_detections = 0;
            $recidive->save();
            $this->utilisateurs->reactiver($utilisateurId);

            return response()->json(['message' => 'Restriction levée avec succès']);
        });
    }

    public function statistiques(): JsonResponse
    {
        $totalDetections = Detection::count();
        $detectionsAujourdHui = Detection::whereDate('date_detection', today())->count();
        $comptesRestreints = RecidiveUtilisateur::where('restreint', true)->count();

        $parDecision = Detection::query()
            ->selectRaw('decision, COUNT(*) as count')
            ->groupBy('decision')
            ->pluck('count', 'decision')
            ->toArray();

        $parType = Detection::query()
            ->selectRaw('type_detection, COUNT(*) as count')
            ->groupBy('type_detection')
            ->pluck('count', 'type_detection')
            ->toArray();

        return response()->json([
            'total_detections' => $totalDetections,
            'detections_aujourdhui' => $detectionsAujourdHui,
            'comptes_restreints' => $comptesRestreints,
            'par_decision' => $parDecision,
            'par_type' => $parType,
        ]);
    }
}
