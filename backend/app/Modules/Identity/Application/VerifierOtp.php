<?php

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Domain\EtatOtp;
use App\Modules\Identity\Domain\RegleOtp;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class VerifierOtp
{
    public function executer(string $email, string $code): string
    {
        $utilisateur = DB::transaction(function () use ($email, $code): ?Utilisateur {
            $utilisateur = Utilisateur::where('email', $email)->first();

            if ($utilisateur === null || $utilisateur->statut !== StatutUtilisateur::Actif) {
                return null;
            }

            $otp = $utilisateur->codesOtp()
                ->where('finalite', 'CONNEXION')
                ->whereNull('utilise_le')
                ->latest('id_otp')
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                return null;
            }

            $etat = RegleOtp::etat(
                DateTimeImmutable::createFromInterface($otp->expire_le),
                $otp->tentatives,
                $otp->utilise_le ? DateTimeImmutable::createFromInterface($otp->utilise_le) : null,
                new DateTimeImmutable,
            );

            if ($etat !== EtatOtp::Valide) {
                return null;
            }

            if (! Hash::check($code, $otp->code_hash)) {
                $otp->increment('tentatives');

                return null;
            }

            // Réussite : on consomme ce code et tous les autres codes de connexion ouverts.
            $utilisateur->codesOtp()
                ->where('finalite', 'CONNEXION')
                ->whereNull('utilise_le')
                ->update(['utilise_le' => now()]);

            return $utilisateur;

        });

        if ($utilisateur === null) {
            throw ValidationException::withMessages([
                'code' => ['Le code est invalide ou a expiré.'],
            ]);
        }

        return $utilisateur->createToken('web')->plainTextToken;
    }
}
