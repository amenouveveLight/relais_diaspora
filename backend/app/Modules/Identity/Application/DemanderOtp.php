<?php

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Application\Ports\EnvoyeurCodeOtp;
use App\Modules\Identity\Domain\RegleOtp;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class DemanderOtp
{
    public function __construct(private readonly EnvoyeurCodeOtp $envoyeur) {}

    /** Ne révèle jamais si le compte existe : retourne toujours sans erreur. */
    public function executer(string $email): void
    {
        $utilisateur = Utilisateur::where('email', $email)->first();

        if ($utilisateur === null || $utilisateur->statut !== StatutUtilisateur::Actif) {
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
