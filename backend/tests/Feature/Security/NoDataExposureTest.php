<?php

namespace Tests\Feature\Security;

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Http\Resources\UtilisateurPublicResource;
use App\Modules\Identity\Infrastructure\Database\Factories\UtilisateurFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class NoDataExposureTest extends TestCase
{
    use RefreshDatabase;

    public function test_aucune_route_get_api_ne_renvoie_le_telephone_ni_email_dun_autre_utilisateur(): void
    {
        $utilisateur1 = UtilisateurFactory::new()->create([
            'nom' => 'Client Observateur',
            'email' => 'observer-user1@example.com',
            'telephone' => '90112233',
            'role' => Role::Client,
        ]);

        $utilisateur2 = UtilisateurFactory::new()->create([
            'nom' => 'Cible Secrete Client',
            'email' => 'secret-user2@example.com',
            'telephone' => '90887766',
            'role' => Role::Client,
        ]);

        $intervenant = UtilisateurFactory::new()->create([
            'nom' => 'Cible Secrete Intervenant',
            'email' => 'secret-worker@example.com',
            'telephone' => '90554433',
            'role' => Role::Intervenant,
        ]);

        $responsable = UtilisateurFactory::new()->create([
            'nom' => 'Responsable Plateforme',
            'email' => 'responsable@example.com',
            'telephone' => '90990011',
            'role' => Role::Responsable,
        ]);

        DB::table('profils_intervenant')->insert([
            'utilisateur_id' => $intervenant->id_utilisateur,
            'type_intervenant' => 'LIVREUR',
            'statut_validation' => 'VALIDE',
            'valide_par' => $responsable->id_utilisateur,
            'valide_le' => now(),
        ]);

        $demandeId = DB::table('demandes')->insertGetId([
            'demandeur_id' => $utilisateur1->id_utilisateur,
            'type' => 'SERVICE',
            'titre' => 'Livraison colis',
            'description' => 'Déposer le colis à la maison.',
            'lieu' => 'Lomé',
            'statut' => 'ATTRIBUEE',
        ], 'id_demande');

        DB::table('offres')->insert([
            'demande_id' => $demandeId,
            'intervenant_id' => $intervenant->id_utilisateur,
            'proposition' => 'Je peux livrer demain.',
            'montant' => 5000,
            'delai_jours' => 1,
            'statut' => 'RETENUE',
        ]);

        DB::table('messages')->insert([
            'demande_id' => $demandeId,
            'auteur_id' => $intervenant->id_utilisateur,
            'texte' => 'Je suis en route.',
        ]);

        DB::table('detections')->insert([
            'utilisateur_id' => $utilisateur2->id_utilisateur,
            'type_contenu' => 'MESSAGE',
            'contenu_id' => $demandeId,
            'type_detection' => 'TELEPHONE',
            'score' => 100,
            'texte_original' => '90 88 77 66',
            'texte_normalise' => '90 88 77 66',
            'detections' => json_encode(['TELEPHONE']),
            'decision' => 'MASQUER_ET_AVERTIR',
        ]);

        DB::table('recidives_utilisateurs')->insert([
            'utilisateur_id' => $utilisateur2->id_utilisateur,
            'compteur_detections' => 3,
            'derniere_detection' => now(),
            'restreint' => true,
            'date_restriction' => now(),
        ]);

        $demandeAutreId = DB::table('demandes')->insertGetId([
            'demandeur_id' => $utilisateur2->id_utilisateur,
            'type' => 'SERVICE',
            'titre' => 'Course urgente',
            'description' => 'Acheter des provisions.',
            'lieu' => 'Lomé',
            'statut' => 'PUBLIEE',
        ], 'id_demande');

        $routesApi = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api'))
            ->filter(fn ($route) => in_array('GET', $route->methods(), true));

        $this->assertNotEmpty($routesApi);

        $acteurs = [
            [
                'acteur' => $utilisateur1,
                'interdits' => [
                    $utilisateur2->email,
                    $utilisateur2->telephone,
                    $intervenant->email,
                    $intervenant->telephone,
                ],
            ],
            [
                'acteur' => $responsable,
                'interdits' => [
                    $utilisateur1->email,
                    $utilisateur1->telephone,
                    $utilisateur2->email,
                    $utilisateur2->telephone,
                    $intervenant->email,
                    $intervenant->telephone,
                ],
            ],
        ];

        foreach ($acteurs as $config) {
            $this->app['auth']->forgetGuards();
            $token = $config['acteur']->createToken('test')->plainTextToken;

            foreach ($routesApi as $route) {
                $uri = preg_replace_callback('/\{([^}]+)\}/', function (array $m) use ($demandeId, $demandeAutreId, $utilisateur2): string {
                    return match ($m[1]) {
                        'demande' => (string) (str_contains($m[0], 'demande') ? $demandeId : $demandeAutreId),
                        'utilisateurId' => (string) $utilisateur2->id_utilisateur,
                        default => '1',
                    };
                }, $route->uri());

                $response = $this->withToken($token)->getJson('/'.$uri);
                $contenu = (string) $response->getContent();

                foreach ($config['interdits'] as $donneeSecrete) {
                    $this->assertStringNotContainsString(
                        $donneeSecrete,
                        $contenu,
                        "La route GET /{$uri} ne doit jamais exposer {$donneeSecrete}"
                    );
                }
            }
        }
    }

    public function test_aucune_route_post_put_patch_api_ne_renvoie_le_telephone_ni_email_dun_autre_utilisateur(): void
    {
        $utilisateur1 = UtilisateurFactory::new()->create([
            'nom' => 'Client Observateur',
            'email' => 'observer-mut@example.com',
            'telephone' => '90112233',
            'role' => Role::Client,
        ]);

        $utilisateur2 = UtilisateurFactory::new()->create([
            'nom' => 'Cible Secrete Client',
            'email' => 'secret-mut-user2@example.com',
            'telephone' => '90887766',
            'role' => Role::Client,
        ]);

        $intervenant = UtilisateurFactory::new()->create([
            'nom' => 'Cible Secrete Intervenant',
            'email' => 'secret-mut-worker@example.com',
            'telephone' => '90554433',
            'role' => Role::Intervenant,
        ]);

        $intervenantEnAttente = UtilisateurFactory::new()->create([
            'nom' => 'Intervenant En Attente',
            'email' => 'secret-mut-pending@example.com',
            'telephone' => '90443322',
            'role' => Role::Intervenant,
        ]);

        $responsable = UtilisateurFactory::new()->create([
            'nom' => 'Responsable Plateforme',
            'email' => 'responsable-mut@example.com',
            'telephone' => '90990011',
            'role' => Role::Responsable,
        ]);

        DB::table('profils_intervenant')->insert([
            'utilisateur_id' => $intervenant->id_utilisateur,
            'type_intervenant' => 'LIVREUR',
            'statut_validation' => 'VALIDE',
            'valide_par' => $responsable->id_utilisateur,
            'valide_le' => now(),
        ]);

        $profilEnAttenteId = DB::table('profils_intervenant')->insertGetId([
            'utilisateur_id' => $intervenantEnAttente->id_utilisateur,
            'type_intervenant' => 'LIVREUR',
            'statut_validation' => 'EN_ATTENTE',
        ], 'id_profil');

        $demandeAttribueeId = DB::table('demandes')->insertGetId([
            'demandeur_id' => $utilisateur1->id_utilisateur,
            'type' => 'SERVICE',
            'titre' => 'Livraison colis',
            'description' => 'Déposer le colis à la maison.',
            'lieu' => 'Lomé',
            'statut' => 'ATTRIBUEE',
        ], 'id_demande');

        DB::table('offres')->insert([
            'demande_id' => $demandeAttribueeId,
            'intervenant_id' => $intervenant->id_utilisateur,
            'proposition' => 'Je peux livrer demain.',
            'montant' => 5000,
            'delai_jours' => 1,
            'statut' => 'RETENUE',
        ]);

        $demandePublieeId = DB::table('demandes')->insertGetId([
            'demandeur_id' => $utilisateur1->id_utilisateur,
            'type' => 'SERVICE',
            'titre' => 'Aide déménagement',
            'description' => 'Transporter des cartons.',
            'lieu' => 'Lomé',
            'statut' => 'PUBLIEE',
        ], 'id_demande');

        $offreEnAttenteId = DB::table('offres')->insertGetId([
            'demande_id' => $demandePublieeId,
            'intervenant_id' => $intervenant->id_utilisateur,
            'proposition' => 'Disponible demain.',
            'montant' => 4500,
            'delai_jours' => 1,
            'statut' => 'EN_ATTENTE',
        ], 'id_offre');

        DB::table('recidives_utilisateurs')->insert([
            'utilisateur_id' => $utilisateur2->id_utilisateur,
            'compteur_detections' => 3,
            'derniere_detection' => now(),
            'restreint' => true,
            'date_restriction' => now(),
        ]);

        $routesMutation = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api'))
            ->filter(fn ($route) => count(array_intersect(['POST', 'PUT', 'PATCH'], $route->methods())) > 0);

        $this->assertNotEmpty($routesMutation);

        $acteurs = [
            [
                'acteur' => $utilisateur1,
                'interdits' => [
                    $utilisateur2->email,
                    $utilisateur2->telephone,
                    $intervenant->email,
                    $intervenant->telephone,
                    $intervenantEnAttente->email,
                    $intervenantEnAttente->telephone,
                ],
            ],
            [
                'acteur' => $intervenant,
                'interdits' => [
                    $utilisateur1->email,
                    $utilisateur1->telephone,
                    $utilisateur2->email,
                    $utilisateur2->telephone,
                    $intervenantEnAttente->email,
                    $intervenantEnAttente->telephone,
                ],
            ],
            [
                'acteur' => $responsable,
                'interdits' => [
                    $utilisateur1->email,
                    $utilisateur1->telephone,
                    $utilisateur2->email,
                    $utilisateur2->telephone,
                    $intervenant->email,
                    $intervenant->telephone,
                    $intervenantEnAttente->email,
                    $intervenantEnAttente->telephone,
                ],
            ],
        ];

        $compteurRegister = 0;

        foreach ($acteurs as $config) {
            foreach ($routesMutation as $route) {
                $this->app['auth']->forgetGuards();
                $token = $config['acteur']->createToken('test')->plainTextToken;

                $methode = collect($route->methods())
                    ->first(fn (string $m) => in_array($m, ['POST', 'PUT', 'PATCH'], true));

                $uri = preg_replace_callback('/\{([^}]+)\}/', function (array $m) use ($demandeAttribueeId, $offreEnAttenteId, $profilEnAttenteId, $utilisateur2): string {
                    return match ($m[1]) {
                        'demande' => (string) $demandeAttribueeId,
                        'offre' => (string) $offreEnAttenteId,
                        'profil' => (string) $profilEnAttenteId,
                        'utilisateurId' => (string) $utilisateur2->id_utilisateur,
                        default => '1',
                    };
                }, $route->uri());

                $payload = match ($route->uri()) {
                    'api/v1/auth/register' => [
                        'nom' => 'Nouveau Test',
                        'pseudonyme' => 'nouveau_test_'.(++$compteurRegister),
                        'email' => 'nouveau'.$compteurRegister.'@example.com',
                        'telephone' => '+2289012349'.$compteurRegister,
                        'mot_de_passe' => 'MotDePasse2026',
                        'mot_de_passe_confirmation' => 'MotDePasse2026',
                        'politique_acceptee' => true,
                        'role' => 'CLIENT',
                    ],
                    'api/v1/auth/login' => [
                        'email' => $utilisateur2->email,
                        'mot_de_passe' => 'faux-mot-de-passe',
                    ],
                    'api/v1/auth/otp/verify' => [
                        'email' => $utilisateur2->email,
                        'code' => '000000',
                    ],
                    'api/v1/demandes' => [
                        'type' => 'SERVICE',
                        'titre' => 'Nouvelle demande test',
                        'description' => 'Description propre de test.',
                        'lieu' => 'Lomé',
                    ],
                    'api/v1/demandes/{demande}/offres' => [
                        'proposition' => 'Proposition propre.',
                        'montant' => 5000,
                        'delai_jours' => 2,
                    ],
                    'api/v1/demandes/{demande}/messages' => [
                        'message' => 'Bonjour, colis en route.',
                    ],
                    'api/v1/demandes/{demande}/etat' => [
                        'etat' => 'EN_COURS',
                    ],
                    'api/v1/admin/intervenants/{profil}/validation' => [
                        'decision' => 'VALIDE',
                    ],
                    default => [],
                };

                $response = $this->withToken($token)->json($methode, '/'.$uri, $payload);
                $contenu = (string) $response->getContent();

                foreach ($config['interdits'] as $donneeSecrete) {
                    $this->assertStringNotContainsString(
                        $donneeSecrete,
                        $contenu,
                        "La route {$methode} /{$uri} ne doit jamais exposer {$donneeSecrete}"
                    );
                }
            }
        }
    }

    public function test_auth_me_renvoie_uniquement_les_contacts_du_proprietaire_et_jamais_ceux_dun_autre(): void
    {
        $utilisateur1 = UtilisateurFactory::new()->create([
            'email' => 'user1@example.com',
            'telephone' => '90123456',
            'role' => Role::Client,
        ]);

        $utilisateur2 = UtilisateurFactory::new()->create([
            'email' => 'user2@example.com',
            'telephone' => '90789012',
            'role' => Role::Client,
        ]);

        $token = $utilisateur1->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/v1/auth/me');
        $response->assertStatus(200);

        $contenu = (string) $response->getContent();
        $this->assertStringContainsString($utilisateur1->email, $contenu);
        $this->assertStringContainsString($utilisateur1->telephone, $contenu);
        $this->assertStringNotContainsString($utilisateur2->email, $contenu);
        $this->assertStringNotContainsString($utilisateur2->telephone, $contenu);
    }

    public function test_utilisateur_public_resource_ne_contient_pas_contacts(): void
    {
        $utilisateur = UtilisateurFactory::new()->create([
            'nom' => 'Nom Prive',
            'email' => 'user@example.com',
            'telephone' => '90123456',
            'role' => Role::Client,
            'statut' => StatutUtilisateur::Actif,
        ]);

        $data = (new UtilisateurPublicResource($utilisateur))->resolve();

        $this->assertSame(['id', 'pseudonyme'], array_keys($data));
        $this->assertArrayNotHasKey('email', $data);
        $this->assertArrayNotHasKey('telephone', $data);
        $this->assertArrayNotHasKey('nom', $data);
    }
}
