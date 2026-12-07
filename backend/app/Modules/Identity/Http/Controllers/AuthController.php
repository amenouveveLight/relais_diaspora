<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Application\Connecter;
use App\Modules\Identity\Application\DemanderOtp;
use App\Modules\Identity\Application\Inscrire;
use App\Modules\Identity\Application\VerifierOtp;
use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Domain\TypeIntervenant;
use App\Modules\Identity\Http\Requests\ConnexionRequest;
use App\Modules\Identity\Http\Requests\DemanderOtpRequest;
use App\Modules\Identity\Http\Requests\InscriptionRequest;
use App\Modules\Identity\Http\Requests\VerifierOtpRequest;
use App\Modules\Identity\Http\Resources\UtilisateurPriveResource;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function inscrire(InscriptionRequest $request, Inscrire $inscrire): JsonResponse
    {
        $type = $request->validated('type_intervenant');

        $utilisateur = $inscrire->executer(
            $request->safe()->only(['nom', 'pseudonyme', 'email', 'telephone', 'mot_de_passe']),
            Role::from($request->validated('role')),
            $type === null ? null : TypeIntervenant::from($type),
        );

        return UtilisateurPriveResource::make($utilisateur->load('profilIntervenant'))
            ->response()
            ->setStatusCode(201);
    }

    public function connecter(ConnexionRequest $request, Connecter $connecter): JsonResponse
    {
        $connecter->executer(
            $request->validated('email'),
            $request->validated('mot_de_passe')
        );

        return response()->json(['message' => 'Si les identifiants sont valides, un code a été envoyé.'], 202);
    }

    public function demanderOtp(DemanderOtpRequest $request, DemanderOtp $demanderOtp): JsonResponse
    {
        $demanderOtp->executer($request->validated('email'));

        return response()->json(['message' => 'Si ce compte existe, un code a été envoyé.'], 202);
    }

    public function verifierOtp(VerifierOtpRequest $request, VerifierOtp $verifierOtp): JsonResponse
    {
        $token = $verifierOtp->executer(
            $request->validated('email'),
            $request->validated('code')
        );

        return response()->json(['token' => $token]);
    }

    public function moi(Request $request): UtilisateurPriveResource
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $request->user();

        return new UtilisateurPriveResource($utilisateur->load('profilIntervenant'));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }
}
