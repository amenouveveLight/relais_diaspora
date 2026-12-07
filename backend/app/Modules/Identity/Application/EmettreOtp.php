<?php

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Application\Ports\EnvoyeurCodeOtp;
use App\Modules\Identity\Domain\RegleOtp;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class EmettreOtp
{
    public function __construct(private readonly EnvoyeurCodeOtp $envoyeur) {}

    /** À n'appeler que pour un utilisateur déjà authentifié par mot de passe. */
    public function executer(Utilisateur $utilisateur): void
    {
        if ($utilisateur->statut !== StatutUtilisateur::Actif) {
            return;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($utilisateur, $code): void {
            $utilisateur->codesOtp()
                ->where('finalite', 'CONNEXION')
                ->whereNull('utilise_le')
                ->update(['utilise_le' => now()]);

            $utilisateur->codesOtp()->create([
                'finalite' => 'CONNEXION',
                'code_hash' => Hash::make($code),
                'expire_le' => RegleOtp::expireLe(new DateTimeImmutable),
                'tentatives' => 0,
            ]);
        });

        $this->envoyeur->envoyer($utilisateur, $code);
    }
}
