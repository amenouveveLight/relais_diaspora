<?php

namespace App\Modules\Moderation\Application;

use App\Modules\Identity\Domain\GestionUtilisateurModeration;
use App\Modules\Moderation\Infrastructure\Models\Detection;
use App\Modules\Moderation\Infrastructure\Models\RecidiveUtilisateur;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

final class SuivreRecedive
{
    public function __construct(private readonly GestionUtilisateurModeration $utilisateurs) {}

    /** @return array{compteur: int, restreint: bool, message: string} */
    public function executer(int $utilisateurId): array
    {
        return DB::transaction(function () use ($utilisateurId): array {
            $maintenant = now();
            $seuil = max(1, (int) Config::get('moderation.recidive.seuil', 3));
            $fenetreJours = max(1, (int) Config::get('moderation.recidive.fenetre_jours', 7));

            DB::table('recidives_utilisateurs')->insertOrIgnore([
                'utilisateur_id' => $utilisateurId,
                'compteur_detections' => 0,
            ]);

            $recidive = RecidiveUtilisateur::query()
                ->where('utilisateur_id', $utilisateurId)
                ->lockForUpdate()
                ->first();

            if ($recidive === null) {
                throw (new ModelNotFoundException)->setModel(RecidiveUtilisateur::class);
            }

            $compteur = Detection::query()
                ->where('utilisateur_id', $utilisateurId)
                ->where('decision', '!=', 'AUTORISER')
                ->where('date_detection', '>=', $maintenant->copy()->subDays($fenetreJours))
                ->count();

            $recidive->compteur_detections = $compteur;
            $recidive->derniere_detection = $maintenant;

            if ($compteur >= $seuil && ! $recidive->restreint) {
                $recidive->restreint = true;
                $recidive->date_restriction = $maintenant;
                $this->utilisateurs->restreindre($utilisateurId);
            }

            $recidive->save();

            if ($recidive->restreint) {
                return [
                    'compteur' => $compteur,
                    'restreint' => true,
                    'message' => 'Seuil de récidive atteint, compte restreint',
                ];
            }

            return [
                'compteur' => $compteur,
                'restreint' => false,
                'message' => 'Détection enregistrée',
            ];
        });
    }
}
