<?php

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Messaging\Domain\AnonymiseurMessagesAuteur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class SupprimerCompte
{
    public function __construct(
        private readonly AnonymiseurMessagesAuteur $anonymiseurMessagesAuteur,
    ) {}

    /** Supprime un compte utilisateur avec anonymisation des données personnelles. */
    public function executer(Utilisateur $utilisateur): void
    {
        DB::transaction(function () use ($utilisateur): void {
            // Anonymiser les données personnelles
            $utilisateur->nom = 'Utilisateur supprimé';
            $utilisateur->pseudonyme = 'deleted_'.$utilisateur->id_utilisateur;
            $utilisateur->email = 'deleted_'.$utilisateur->id_utilisateur.'@deleted.local';
            $utilisateur->telephone = '+00000000000';
            $utilisateur->mot_de_passe = ''; // Mot de passe invalidé
            $utilisateur->statut = StatutUtilisateur::Supprime;
            $utilisateur->supprime_le = now();
            $utilisateur->save();

            // Révoquer tous les tokens d'accès
            $utilisateur->tokens()->delete();

            // Supprimer les codes OTP
            $utilisateur->codesOtp()->delete();

            // Anonymiser les messages de l'utilisateur
            $this->anonymiseurMessagesAuteur->anonymiserPour((int) $utilisateur->id_utilisateur);

            Log::info('Compte utilisateur supprimé', [
                'utilisateur_id' => $utilisateur->id_utilisateur,
                'date_suppression' => now()->toIso8601String(),
            ]);
        });
    }
}
