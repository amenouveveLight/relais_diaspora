<?php

namespace App\Modules\Requests\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Domain\Role;
use App\Modules\Moderation\Domain\AnalyseurTexteModeration;
use App\Modules\Moderation\Domain\DecisionModeration;
use App\Modules\Requests\Application\AnnulerMission;
use App\Modules\Requests\Application\ConfirmerMission;
use App\Modules\Requests\Application\DemarrerMission;
use App\Modules\Requests\Application\DeposerEtapeMission;
use App\Modules\Requests\Application\GenererCodeRemiseMission;
use App\Modules\Requests\Application\LivrerMission;
use App\Modules\Requests\Application\MettreEnRouteMission;
use App\Modules\Requests\Application\RegenererCodeRemiseMission;
use App\Modules\Requests\Application\StockerFichier;
use App\Modules\Requests\Domain\ActeurMissionNonAutorise;
use App\Modules\Requests\Domain\CodeRemiseInvalide;
use App\Modules\Requests\Domain\CodeRemiseNonDisponible;
use App\Modules\Requests\Domain\TransitionMissionInvalide;
use App\Modules\Requests\Domain\UsageFichier;
use App\Modules\Requests\Infrastructure\Models\EtapeMission;
use App\Modules\Requests\Infrastructure\Models\Fichier;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class MissionController extends Controller
{
    public function showForDemande(Request $request, int $demande): JsonResponse
    {
        $mission = Mission::query()->where('demande_id', $demande)->firstOrFail();
        $utilisateurId = (int) $request->user()->getAuthIdentifier();

        abort_unless(
            (int) $mission->client_id === $utilisateurId || (int) $mission->intervenant_id === $utilisateurId,
            404
        );

        return $this->missionResponse($mission->load('etapes'));
    }

    public function demarrer(Request $request, int $mission, DemarrerMission $demarrer): JsonResponse
    {
        return $this->transitionResponse(fn () => $demarrer->executer(
            $mission,
            (int) $request->user()->getAuthIdentifier(),
        ));
    }

    public function deposerEtape(
        Request $request,
        int $mission,
        DeposerEtapeMission $deposer,
        AnalyseurTexteModeration $analyser,
        StockerFichier $stocker,
    ): JsonResponse {
        $donnees = $request->validate([
            'description' => ['required', 'string', 'min:1', 'max:5000'],
            'fichiers' => ['nullable', 'array', 'max:10'],
            'fichiers.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp'],
        ]);

        $utilisateurId = (int) $request->user()->getAuthIdentifier();
        $resultatAnalyse = $analyser->executer(
            $donnees['description'],
            $utilisateurId,
            'ETAPE',
            $mission,
        );

        if ($resultatAnalyse->decision !== DecisionModeration::Autoriser) {
            throw ValidationException::withMessages(['description' => ['La description contient des informations de contact non autorisées.']]);
        }

        try {
            $missionModel = $deposer->executer($mission, $utilisateurId, $donnees['description']);
        } catch (ActeurMissionNonAutorise $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 403);
        } catch (TransitionMissionInvalide $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 409);
        }

        $fichiers = [];
        if (isset($donnees['fichiers'])) {
            $derniereEtape = EtapeMission::where('mission_id', $missionModel->id_mission)
                ->orderBy('date_creation', 'desc')
                ->first();

            foreach ($donnees['fichiers'] as $fichier) {
                $metadata = $stocker->executer($fichier);

                $fichierEnregistre = Fichier::create([
                    'etape_id' => $derniereEtape->id_etape,
                    'usage' => UsageFichier::Preuve,
                    'type_mime' => $metadata['type_mime'],
                    'taille' => $metadata['taille'],
                    'empreinte' => $metadata['empreinte'],
                    'nom_stockage' => $metadata['nom_stockage'],
                    'depose_par' => $utilisateurId,
                ]);

                $fichiers[] = [
                    'id_fichier' => $fichierEnregistre->id_fichier,
                    'type_mime' => $fichierEnregistre->type_mime,
                    'taille' => $fichierEnregistre->taille,
                ];
            }
        }

        return $this->missionResponse(
            $missionModel->load('etapes'),
            $fichiers === [] ? 200 : 201,
        );
    }

    public function mettreEnRoute(Request $request, int $mission, MettreEnRouteMission $mettreEnRoute): JsonResponse
    {
        return $this->transitionResponse(fn () => $mettreEnRoute->executer(
            $mission,
            (int) $request->user()->getAuthIdentifier(),
        ));
    }

    public function livrer(Request $request, int $mission, LivrerMission $livrer): JsonResponse
    {
        return $this->transitionResponse(fn () => $livrer->executer(
            $mission,
            (int) $request->user()->getAuthIdentifier(),
        ));
    }

    public function confirmer(Request $request, int $mission, ConfirmerMission $confirmer): JsonResponse
    {
        $donnees = $request->validate(['code' => ['required', 'string', 'regex:/^\d{6}$/']]);

        try {
            return $this->missionResponse($confirmer->executer(
                $mission,
                (int) $request->user()->getAuthIdentifier(),
                $donnees['code'],
            ));
        } catch (ActeurMissionNonAutorise $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 403);
        } catch (TransitionMissionInvalide $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 409);
        } catch (CodeRemiseInvalide $erreur) {
            throw ValidationException::withMessages(['code' => [$erreur->getMessage()]]);
        }
    }

    public function annuler(Request $request, int $mission, AnnulerMission $annuler): JsonResponse
    {
        $donnees = $request->validate(['raison' => ['nullable', 'string', 'max:1000']]);

        try {
            $resultat = $annuler->executer(
                $mission,
                (int) $request->user()->getAuthIdentifier(),
                Role::from($request->user()->role->value),
                $donnees['raison'] ?? null,
            );

            return $this->missionResponse($resultat);
        } catch (ActeurMissionNonAutorise $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 403);
        } catch (TransitionMissionInvalide $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 409);
        }
    }

    public function afficherCodeRemise(
        Request $request,
        int $mission,
        GenererCodeRemiseMission $generer,
    ): JsonResponse {
        try {
            return response()->json($generer->executer(
                $mission,
                (int) $request->user()->getAuthIdentifier(),
            ));
        } catch (ActeurMissionNonAutorise $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 403);
        } catch (CodeRemiseNonDisponible $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 409);
        }
    }

    public function regenererCodeRemise(
        Request $request,
        int $mission,
        RegenererCodeRemiseMission $regenerer,
    ): JsonResponse {
        try {
            return response()->json([
                'code' => $regenerer->executer($mission, (int) $request->user()->getAuthIdentifier()),
            ]);
        } catch (ActeurMissionNonAutorise $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 403);
        } catch (CodeRemiseNonDisponible $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 409);
        }
    }

    /** @param Closure(): Mission $transition */
    private function transitionResponse(Closure $transition): JsonResponse
    {
        try {
            return $this->missionResponse($transition());
        } catch (ActeurMissionNonAutorise $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 403);
        } catch (TransitionMissionInvalide $erreur) {
            return response()->json(['message' => $erreur->getMessage()], 409);
        }
    }

    private function missionResponse(Mission $mission, int $status = 200): JsonResponse
    {
        $mission->loadMissing(['etapes.fichiers']);

        return response()->json([
            'data' => [
                'id_mission' => $mission->id_mission,
                'demande_id' => $mission->demande_id,
                'offre_id' => $mission->offre_id,
                'statut' => $mission->statut->value,
                'date_creation' => $mission->date_creation->toIso8601String(),
                'date_modification' => $mission->date_modification?->toIso8601String(),
                'date_debut' => $mission->date_debut?->toIso8601String(),
                'date_cloture' => $mission->date_cloture?->toIso8601String(),
                'etapes' => $mission->etapes->map(fn (EtapeMission $etape): array => [
                    'id_etape' => $etape->id_etape,
                    'acteur_id' => $etape->acteur_id,
                    'statut' => $etape->statut->value,
                    'description' => $etape->description,
                    'date_creation' => $etape->date_creation->toIso8601String(),
                    'fichiers' => $etape->fichiers->map(fn (Fichier $fichier): array => [
                        'id_fichier' => $fichier->id_fichier,
                        'type_mime' => $fichier->type_mime,
                        'taille' => $fichier->taille,
                    ])->all(),
                ])->all(),
            ],
        ], $status);
    }
}
