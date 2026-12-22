<?php

namespace App\Modules\Requests\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Domain\LecteurUtilisateur;
use App\Modules\Requests\Application\StockerFichier;
use App\Modules\Requests\Domain\UsageFichier;
use App\Modules\Requests\Http\Requests\DeposerFichierRequest;
use App\Modules\Requests\Infrastructure\Models\Fichier;
use App\Modules\Requests\Infrastructure\Models\Offre;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class FichierController extends Controller
{
    public function deposerPourOffre(
        Request $request,
        int $offre,
        DeposerFichierRequest $validation,
        StockerFichier $stocker,
    ): JsonResponse {
        $offreModel = Offre::findOrFail($offre);
        $utilisateurId = (int) $request->user()->getAuthIdentifier();

        if ((int) $offreModel->intervenant_id !== $utilisateurId) {
            return response()->json(['message' => 'Vous n\'êtes pas l\'auteur de cette offre.'], 403);
        }

        $metadata = $stocker->executer($request->file('fichier'));

        $fichier = Fichier::create([
            'offre_id' => $offre,
            'usage' => UsageFichier::from($request->input('usage')),
            'type_mime' => $metadata['type_mime'],
            'taille' => $metadata['taille'],
            'empreinte' => $metadata['empreinte'],
            'nom_stockage' => $metadata['nom_stockage'],
            'depose_par' => $utilisateurId,
        ]);

        return response()->json([
            'data' => [
                'id_fichier' => $fichier->id_fichier,
                'type_mime' => $fichier->type_mime,
                'taille' => $fichier->taille,
            ],
        ], 201);
    }

    public function deposerPourProfil(
        Request $request,
        DeposerFichierRequest $validation,
        StockerFichier $stocker,
        LecteurUtilisateur $lecteurUtilisateur,
    ): JsonResponse {
        $utilisateurId = (int) $request->user()->getAuthIdentifier();
        $profilId = $lecteurUtilisateur->profilIntervenantIdDe($utilisateurId);

        if ($profilId === null) {
            return response()->json(['message' => 'Aucun profil intervenant trouvé.'], 404);
        }

        $metadata = $stocker->executer($request->file('fichier'));

        $fichier = Fichier::create([
            'profil_id' => $profilId,
            'usage' => UsageFichier::from($request->input('usage')),
            'type_mime' => $metadata['type_mime'],
            'taille' => $metadata['taille'],
            'empreinte' => $metadata['empreinte'],
            'nom_stockage' => $metadata['nom_stockage'],
            'depose_par' => $utilisateurId,
        ]);

        return response()->json([
            'data' => [
                'id_fichier' => $fichier->id_fichier,
                'type_mime' => $fichier->type_mime,
                'taille' => $fichier->taille,
            ],
        ], 201);
    }

    public function telecharger(
        Request $request,
        int $fichier,
        LecteurUtilisateur $lecteurUtilisateur,
    ): StreamedResponse {
        $fichierModel = Fichier::findOrFail($fichier);
        $utilisateurId = (int) $request->user()->getAuthIdentifier();
        $role = $request->user()->role->value;
        $autorise = false;

        if ($fichierModel->etape_id !== null) {
            $etape = $fichierModel->etape;
            $mission = $etape->mission;
            $autorise = (int) $mission->client_id === $utilisateurId
                || (int) $mission->intervenant_id === $utilisateurId;
        } elseif ($fichierModel->offre_id !== null) {
            $offre = $fichierModel->offre;
            $demande = $offre->demande;
            $autorise = (int) $demande->demandeur_id === $utilisateurId
                || (int) $offre->intervenant_id === $utilisateurId;
        } elseif ($fichierModel->profil_id !== null) {
            $proprietaireId = $lecteurUtilisateur->proprietaireProfilIntervenant((int) $fichierModel->profil_id);
            $autorise = $proprietaireId === $utilisateurId
                || $role === 'RESPONSABLE';
        }

        if (! $autorise) {
            abort(404);
        }

        $response = Storage::disk('private')->download($fichierModel->nom_stockage);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
