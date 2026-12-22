<?php

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Domain\FinaliteOtp;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;

final class Connecter
{
    /** Hash bcrypt factice : un e-mail inconnu coûte le même calcul qu'un e-mail connu. */
    private const HASH_FACTICE = '$2y$12$abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0';

    public function __construct(private readonly EmettreOtp $emettreOtp) {}

    /** Ne révèle jamais pourquoi la connexion échoue : retourne toujours sans erreur. */
    public function executer(string $email, string $motDePasse): void
    {
        $utilisateur = Utilisateur::where('email', $email)->first();

        $valide = Hash::check($motDePasse, $utilisateur->mot_de_passe ?? self::HASH_FACTICE);

        if ($utilisateur === null || ! $valide) {
            return;
        }

        $this->emettreOtp->executer($utilisateur->id_utilisateur, FinaliteOtp::Inscription);
    }
}
