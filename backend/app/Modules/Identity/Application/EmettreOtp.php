<?php

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Application\Ports\EnvoyeurCodeOtp;
use App\Modules\Identity\Domain\EmetteurOtp as EmetteurOtpContrat;
use App\Modules\Identity\Domain\FinaliteOtp;
use App\Modules\Identity\Domain\RegleOtp;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class EmettreOtp implements EmetteurOtpContrat
{
    public function __construct(private readonly EnvoyeurCodeOtp $envoyeur) {}

    public function executer(int $utilisateurId, FinaliteOtp $finalite): void
    {
        $utilisateur = Utilisateur::query()->find($utilisateurId);

        if ($utilisateur === null) {
            return;
        }

        if ($utilisateur->statut !== StatutUtilisateur::Actif) {
            return;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $finaliteOtp = $finalite->value;

        DB::transaction(function () use ($utilisateur, $code, $finaliteOtp): void {
            $utilisateur->codesOtp()
                ->where('finalite', $finaliteOtp)
                ->whereNull('utilise_le')
                ->update(['utilise_le' => now()]);

            $utilisateur->codesOtp()->create([
                'finalite' => $finaliteOtp,
                'code_hash' => Hash::make($code),
                'expire_le' => RegleOtp::expireLe(new DateTimeImmutable),
                'tentatives' => 0,
            ]);
        });

        $this->envoyeur->envoyer($utilisateur, $code);
    }
}
