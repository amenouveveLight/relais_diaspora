<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Application\DemanderOtp;
use App\Modules\Identity\Application\VerifierOtp;
use App\Modules\Identity\Http\Requests\DemanderOtpRequest;
use App\Modules\Identity\Http\Requests\VerifierOtpRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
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

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }
}
