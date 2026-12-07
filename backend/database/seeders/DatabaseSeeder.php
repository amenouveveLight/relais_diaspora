<?php

namespace Database\Seeders;

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\ProfilIntervenant;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /** Comptes de démonstration : mot de passe commun « password », jamais en production. */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Le seeder de démonstration est interdit en production.');
        }

        $responsable = $this->compte('Responsable Démo', 'responsable_demo', 'responsable@demo.test', '+22890000001', Role::Responsable);
        $this->compte('Administrateur Démo', 'admin_demo', 'admin@demo.test', '+22890000002', Role::Administrateur);
        $this->compte('Client Démo', 'client_demo', 'client@demo.test', '+22890000003', Role::Client);

        $valide = $this->compte('Livreur Démo', 'livreur_demo', 'livreur@demo.test', '+22890000004', Role::Intervenant);
        $this->profil($valide, 'LIVREUR')->forceFill([
            'statut_validation' => 'VALIDE',
            'valide_par' => $responsable->id_utilisateur,
            'valide_le' => now(),
        ])->save();

        $enAttente = $this->compte('Gardien Démo', 'gardien_demo', 'gardien@demo.test', '+22890000005', Role::Intervenant);
        $this->profil($enAttente, 'GARDIEN');
    }

    private function compte(string $nom, string $pseudonyme, string $email, string $telephone, Role $role): Utilisateur
    {
        return Utilisateur::factory()->role($role)->create([
            'nom' => $nom,
            'pseudonyme' => $pseudonyme,
            'email' => $email,
            'telephone' => $telephone,
        ]);
    }

    private function profil(Utilisateur $utilisateur, string $type): ProfilIntervenant
    {
        return ProfilIntervenant::create([
            'utilisateur_id' => $utilisateur->id_utilisateur,
            'type_intervenant' => $type,
        ]);
    }
}
