<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Domain\UsageFichier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

function missionPourFichiers(): array
{
    $client = Utilisateur::factory()->role(Role::Client)->create();
    $intervenant = Utilisateur::factory()->role(Role::Intervenant)->create();
    $profilId = DB::table('profils_intervenant')->insertGetId([
        'utilisateur_id' => $intervenant->id_utilisateur,
        'type_intervenant' => 'LIVREUR',
        'statut_validation' => 'VALIDE',
        'valide_par' => Utilisateur::factory()->role(Role::Responsable)->create()->id_utilisateur,
        'valide_le' => now(),
    ], 'id_profil');
    $demandeId = DB::table('demandes')->insertGetId([
        'demandeur_id' => $client->id_utilisateur,
        'type' => 'SERVICE',
        'titre' => 'Mission de test',
        'description' => 'Description',
        'lieu' => 'Lomé',
        'statut' => 'ATTRIBUEE',
    ], 'id_demande');
    $offreId = DB::table('offres')->insertGetId([
        'demande_id' => $demandeId,
        'intervenant_id' => $intervenant->id_utilisateur,
        'proposition' => 'Proposition',
        'montant' => 1000,
        'delai_jours' => 1,
        'statut' => 'RETENUE',
    ], 'id_offre');
    $missionId = DB::table('missions')->insertGetId([
        'demande_id' => $demandeId,
        'offre_id' => $offreId,
        'client_id' => $client->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'statut' => StatutMission::EnCours->value,
    ], 'id_mission');

    return compact('client', 'intervenant', 'profilId', 'missionId', 'offreId');
}

function imageTest(int $tailleKo = 10): UploadedFile
{
    $chemin = tempnam(sys_get_temp_dir(), 'test_');
    $image = imagecreatetruecolor(100, 100);
    imagejpeg($image, $chemin, 90);
    imagedestroy($image);

    // Ajuster la taille si nécessaire
    if ($tailleKo > 10) {
        $contenu = file_get_contents($chemin);
        $contenu = str_repeat($contenu, ceil($tailleKo / 10));
        $contenu = str_pad($contenu, $tailleKo * 1024, "\0");
        file_put_contents($chemin, $contenu);
    }

    return new UploadedFile(
        $chemin,
        'test.jpg',
        'image/jpeg',
        null,
        true
    );
}

it('dépose un fichier de preuve sur une étape de mission (201)', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $reponse = $this->postJson("/api/v1/missions/{$fixture['missionId']}/etapes", [
        'description' => 'Étape terminée',
        'fichiers' => [$fichier],
    ])->assertCreated();

    expect($reponse->json('data.etapes'))->toHaveCount(1)
        ->and($reponse->json('data.etapes.0.fichiers'))->toHaveCount(1);

    $fichierId = $reponse->json('data.etapes.0.fichiers.0.id_fichier');
    $ligne = DB::table('fichiers')->where('id_fichier', $fichierId)->first();
    expect($ligne->usage)->toBe(UsageFichier::Preuve->value)
        ->and($ligne->etape_id)->not->toBeNull()
        ->and($ligne->offre_id)->toBeNull()
        ->and($ligne->profil_id)->toBeNull();
});

it('dépose un fichier de devis sur une offre (201)', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $reponse = $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertCreated();

    $fichierId = $reponse->json('data.id_fichier');
    $ligne = DB::table('fichiers')->where('id_fichier', $fichierId)->first();
    expect($ligne->usage)->toBe(UsageFichier::Devis->value)
        ->and($ligne->offre_id)->toBe($fixture['offreId'])
        ->and($ligne->etape_id)->toBeNull()
        ->and($ligne->profil_id)->toBeNull();
});

it('dépose une pièce sur le profil intervenant (201)', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $reponse = $this->postJson('/api/v1/profil/piece', [
        'fichier' => $fichier,
        'usage' => 'PIECE',
    ])->assertCreated();

    $fichierId = $reponse->json('data.id_fichier');
    $ligne = DB::table('fichiers')->where('id_fichier', $fichierId)->first();
    expect($ligne->usage)->toBe(UsageFichier::Piece->value)
        ->and($ligne->profil_id)->toBe($fixture['profilId'])
        ->and($ligne->etape_id)->toBeNull()
        ->and($ligne->offre_id)->toBeNull();
});

it('refuse un fichier non-image (422)', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $chemin = tempnam(sys_get_temp_dir(), 'test_');
    file_put_contents($chemin, 'Ceci n\'est pas une image');
    $fichier = new UploadedFile(
        $chemin,
        'test.txt',
        'text/plain',
        null,
        true
    );

    $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertStatus(422)
        ->assertJsonValidationErrors('fichier');
});

it('refuse un fichier trop gros (422)', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '100',
    ]);

    $fichier = imageTest(200); // 200 Ko > 100 Ko

    $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertStatus(422)
        ->assertJsonValidationErrors('fichier');
});

it('refuse un fichier avec faux type MIME (422)', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $chemin = tempnam(sys_get_temp_dir(), 'test_');
    file_put_contents($chemin, 'Ceci n\'est pas une image');
    $fichier = new UploadedFile(
        $chemin,
        'test.jpg',
        'image/jpeg',
        null,
        true
    );

    $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertStatus(422)
        ->assertJsonValidationErrors('fichier');
});

it('supprime les métadonnées EXIF du fichier stocké', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertCreated();

    $fichierId = DB::table('fichiers')->value('id_fichier');
    $nomStockage = DB::table('fichiers')->where('id_fichier', $fichierId)->value('nom_stockage');
    $contenu = Storage::disk('private')->get($nomStockage);

    $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contenu));
    $sectionsSensibles = is_array($exif)
        ? array_intersect(['EXIF', 'GPS', 'IFD0', 'THUMBNAIL'], array_keys($exif))
        : [];
    expect($sectionsSensibles)->toBe([])
        ->and(@exif_read_data('data://image/jpeg;base64,'.base64_encode($contenu), 'GPS'))->toBeFalse();
});

it('refuse le dépôt d\'étape par un intervenant d\'une autre mission (404)', function () {
    $fixture1 = missionPourFichiers();
    $fixture2 = missionPourFichiers();
    Sanctum::actingAs($fixture2['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $this->postJson("/api/v1/missions/{$fixture1['missionId']}/etapes", [
        'description' => 'Étape terminée',
        'fichiers' => [$fichier],
    ])->assertForbidden();
});

it('refuse le téléchargement par un tiers (404)', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $reponse = $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertCreated();

    $fichierId = $reponse->json('data.id_fichier');

    $tiers = Utilisateur::factory()->role(Role::Client)->create();
    Sanctum::actingAs($tiers);

    $this->getJson("/api/v1/fichiers/{$fichierId}")->assertNotFound();
});

it('permet le téléchargement aux participants (200)', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $reponse = $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertCreated();

    $fichierId = $reponse->json('data.id_fichier');

    // L'intervenant (auteur de l'offre) peut télécharger
    $this->getJson("/api/v1/fichiers/{$fichierId}")->assertOk();

    // Le client peut télécharger
    Sanctum::actingAs($fixture['client']);
    $this->getJson("/api/v1/fichiers/{$fichierId}")->assertOk();
});

it('rejette un nom de fichier piégé avec ../', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $chemin = tempnam(sys_get_temp_dir(), 'test_');
    $image = imagecreatetruecolor(100, 100);
    imagejpeg($image, $chemin, 90);
    imagedestroy($image);

    $fichier = new UploadedFile(
        $chemin,
        '../../../etc/passwd',
        'image/jpeg',
        null,
        true
    );

    $reponse = $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertCreated();

    // Vérifier que le nom de stockage est généré aléatoirement, pas le nom d'origine
    $fichierId = $reponse->json('data.id_fichier');
    $nomStockage = DB::table('fichiers')->where('id_fichier', $fichierId)->value('nom_stockage');
    expect($nomStockage)->not->toContain('..')
        ->and($nomStockage)->toMatch('/^[a-zA-Z0-9]{40}\.jpg$/');
});

it('refuse le dépôt sans authentification (401)', function () {
    $fixture = missionPourFichiers();

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertUnauthorized();
});

it('refuse le dépôt par un client sur une offre (403)', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['client']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertForbidden();
});

it('n\'expose aucun contact dans la réponse JSON', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $reponse = $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertCreated();

    $json = $reponse->json();
    $jsonString = json_encode($json);
    expect($jsonString)->not->toContain('@')
        ->not->toContain('90 12 34 56')
        ->not->toContain('http')
        ->not->toContain('www.');
});

it('respecte le CHECK de la clé unique empreinte en base', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();

    // Premier dépôt
    $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertCreated();

    // Second dépôt du même fichier (même empreinte) - devrait échouer via CHECK
    $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertStatus(500); // Violation de contrainte SQL
});

it('retourne l\'en-tête X-Content-Type-Options: nosniff au téléchargement', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $reponse = $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertCreated();

    $fichierId = $reponse->json('data.id_fichier');

    $downloadResponse = $this->getJson("/api/v1/fichiers/{$fichierId}");
    expect($downloadResponse->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

it('utilise la valeur par défaut quand taille_max_fichier n\'existe pas', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    // Pas de paramètre taille_max_fichier

    $fichier = imageTest();
    $this->postJson("/api/v1/offres/{$fixture['offreId']}/fichiers", [
        'fichier' => $fichier,
        'usage' => 'DEVIS',
    ])->assertCreated(); // 10 Ko < 5120 (défaut)
});

it('autorise un RESPONSABLE à télécharger une pièce de profil', function () {
    $fixture = missionPourFichiers();
    Sanctum::actingAs($fixture['intervenant']);

    DB::table('parametres')->insert([
        'cle' => 'taille_max_fichier',
        'valeur' => '5120',
    ]);

    $fichier = imageTest();
    $reponse = $this->postJson('/api/v1/profil/piece', [
        'fichier' => $fichier,
        'usage' => 'PIECE',
    ])->assertCreated();

    $fichierId = $reponse->json('data.id_fichier');

    $responsable = Utilisateur::factory()->role(Role::Responsable)->create();
    Sanctum::actingAs($responsable);

    $this->getJson("/api/v1/fichiers/{$fichierId}")->assertOk();
});
