<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

function ligneUtilisateur(array $surcharge = []): array
{
    static $n = 0;
    $n++;

    return array_merge([
        'nom' => "Personne {$n}",
        'pseudonyme' => "pseudo_{$n}",
        'email' => "personne{$n}@example.com",
        'telephone' => '+22890000000',
        'mot_de_passe' => 'hash',
        'role' => 'CLIENT',
        'politique_acceptee_le' => now(),
    ], $surcharge);
}

function idUtilisateur(): int
{
    return DB::table('utilisateurs')->insertGetId(ligneUtilisateur(), 'id_utilisateur');
}

it('refuse un rôle inconnu', function () {
    expect(fn () => DB::table('utilisateurs')->insert(ligneUtilisateur(['role' => 'PIRATE'])))
        ->toThrow(QueryException::class);
});

it('refuse un statut inconnu', function () {
    expect(fn () => DB::table('utilisateurs')->insert(ligneUtilisateur(['statut' => 'INACTIF'])))
        ->toThrow(QueryException::class);
});

it('refuse deux comptes avec le même pseudonyme', function () {
    DB::table('utilisateurs')->insert(ligneUtilisateur(['pseudonyme' => 'kofi']));

    expect(fn () => DB::table('utilisateurs')->insert(ligneUtilisateur(['pseudonyme' => 'kofi'])))
        ->toThrow(QueryException::class);
});

it('refuse un second profil pour le même intervenant', function () {
    $id = idUtilisateur();
    DB::table('profils_intervenant')->insert(['utilisateur_id' => $id, 'type_intervenant' => 'LIVREUR']);

    expect(fn () => DB::table('profils_intervenant')->insert(['utilisateur_id' => $id, 'type_intervenant' => 'GARDIEN']))
        ->toThrow(QueryException::class);
});

it('refuse un profil validé sans responsable ni date', function () {
    $id = idUtilisateur();

    expect(fn () => DB::table('profils_intervenant')->insert([
        'utilisateur_id' => $id,
        'type_intervenant' => 'LIVREUR',
        'statut_validation' => 'VALIDE',
    ]))->toThrow(QueryException::class);
});

it('refuse une finalité OTP inconnue', function () {
    $id = idUtilisateur();

    expect(fn () => DB::table('codes_otp')->insert([
        'utilisateur_id' => $id,
        'finalite' => 'AUTRE',
        'code_hash' => 'hash',
        'expire_le' => now()->addMinutes(5),
    ]))->toThrow(QueryException::class);
});

it('stocke le mot de passe haché', function () {
    $utilisateur = Utilisateur::factory()->create(['mot_de_passe' => 'secret-123']);

    expect($utilisateur->mot_de_passe)->not->toBe('secret-123')
        ->and(Hash::check('secret-123', $utilisateur->mot_de_passe))->toBeTrue();
});

it('ne sérialise jamais les contacts par défaut', function () {
    $donnees = Utilisateur::factory()->make()->toArray();

    expect($donnees)->not->toHaveKeys(['nom', 'email', 'telephone', 'mot_de_passe']);
});

it('accepte en base chaque valeur de l\'enum StatutUtilisateur', function () {
    foreach (StatutUtilisateur::cases() as $statut) {
        $utilisateur = Utilisateur::factory()->create(['statut' => $statut]);

        expect($utilisateur->fresh()->statut)->toBe($statut);
    }
});

it('accepte en base chaque valeur de l\'enum Role', function () {
    foreach (Role::cases() as $role) {
        $utilisateur = Utilisateur::factory()->create(['role' => $role]);

        expect($utilisateur->fresh()->role)->toBe($role);
    }
});
