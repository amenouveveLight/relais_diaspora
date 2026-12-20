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
    public function executer(int $utilisateurId, string $code, string $finalite): void
    {
        DB::transaction(function () use ($utilisateurId, $code, $finalite): void {
            $utilisateur = Utilisateur::whereKey($utilisateurId)->first();

            if ($utilisateur === null || $utilisateur->statut !== StatutUtilisateur::Actif) {
                throw ValidationException::withMessages([
                    'code' => ['Le code est invalide ou a expiré.'],
                ]);
            }

            $otp = $utilisateur->codesOtp()
                ->where('finalite', $finalite)
                ->whereNull('utilise_le')
                ->latest('id_otp')
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                throw ValidationException::withMessages([
                    'code' => ['Le code est invalide ou a expiré.'],
                ]);
            }

            $etat = RegleOtp::etat(
                DateTimeImmutable::createFromInterface($otp->expire_le),
                $otp->tentatives,
                $otp->utilise_le ? DateTimeImmutable::createFromInterface($otp->utilise_le) : null,
                new DateTimeImmutable,
            );

            if ($etat !== EtatOtp::Valide) {
                throw ValidationException::withMessages([
                    'code' => ['Le code est invalide ou a expiré.'],
                ]);
            }

            if (! Hash::check($code, $otp->code_hash)) {
                $otp->increment('tentatives');

                throw ValidationException::withMessages([
                    'code' => ['Le code est invalide ou a expiré.'],
                ]);
            }

            // Réussite : on consomme ce code et tous les autres codes de cette finalité ouverts.
            $utilisateur->codesOtp()
                ->where('finalite', $finalite)
                ->whereNull('utilise_le')
                ->update(['utilise_le' => now()]);
        });
    }
}
