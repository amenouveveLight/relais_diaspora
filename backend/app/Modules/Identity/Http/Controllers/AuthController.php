<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Application\Connecter;
use App\Modules\Identity\Application\Inscrire;
use App\Modules\Identity\Application\VerifierOtp;
use App\Modules\Identity\Domain\FinaliteOtp;
use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Domain\TypeIntervenant;
use App\Modules\Identity\Http\Requests\ConnexionRequest;
use App\Modules\Identity\Http\Requests\InscriptionRequest;
use App\Modules\Identity\Http\Requests\VerifierOtpRequest;
use App\Modules\Identity\Http\Resources\UtilisateurPriveResource;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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

    public function verifierOtp(VerifierOtpRequest $request, VerifierOtp $verifierOtp): JsonResponse
    {
        $email = $request->validated('email');
        $code = $request->validated('code');

        $utilisateur = Utilisateur::where('email', $email)->first();

        if ($utilisateur === null) {
            throw ValidationException::withMessages([
                'code' => ['Le code est invalide ou a expiré.'],
            ]);
        }

        // Vérifier l'OTP avec l'ID utilisateur et la finalité CONNEXION
        $verifierOtp->executer($utilisateur->id_utilisateur, $code, FinaliteOtp::Inscription);

        // Générer le token
        $token = $utilisateur->createToken('web')->plainTextToken;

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
