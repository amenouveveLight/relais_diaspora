<?php

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Requests\Domain\StatutDemande;
use App\Modules\Requests\Domain\StatutOffre;
use App\Modules\Requests\Domain\TypeDemande;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function ligneDemande(array $surcharge = []): array
{
    static $n = 0;
    $n++;

    return array_merge([
        'demandeur_id' => Utilisateur::factory()->create()->id_utilisateur,
        'type' => 'SERVICE',
        'titre' => "Demande {$n}",
        'description' => 'Description',
        'lieu' => 'Lomé',
    ], $surcharge);
}

function idDemande(array $surcharge = []): int
{
    return DB::table('demandes')->insertGetId(ligneDemande($surcharge), 'id_demande');
}

function ligneOffre(int $demandeId, array $surcharge = []): array
{
    return array_merge([
        'demande_id' => $demandeId,
        'intervenant_id' => Utilisateur::factory()->create()->id_utilisateur,
        'proposition' => 'Je m\'en occupe',
        'montant' => 5000,
        'delai_jours' => 2,
    ], $surcharge);
}

it('refuse une course sans budget plafond', function () {
    expect(fn () => DB::table('demandes')->insert(ligneDemande(['type' => 'COURSE'])))
        ->toThrow(QueryException::class);
});

it('refuse un budget nul ou négatif', function () {
    expect(fn () => DB::table('demandes')->insert(ligneDemande(['budget_max' => 0])))
        ->toThrow(QueryException::class);
});

it('accepte en base chaque valeur de TypeDemande', function () {
    foreach (TypeDemande::cases() as $type) {
        $id = idDemande(['type' => $type->value, 'budget_max' => 10000]);

        expect(DB::table('demandes')->where('id_demande', $id)->value('type'))->toBe($type->value);
    }
});

it('accepte en base chaque valeur de StatutDemande', function () {
    foreach (StatutDemande::cases() as $statut) {
        $id = idDemande(['statut' => $statut->value]);

        expect(DB::table('demandes')->where('id_demande', $id)->value('statut'))->toBe($statut->value);
    }
});

it('accepte en base chaque valeur de StatutOffre', function () {
    $demande = idDemande();

    foreach (StatutOffre::cases() as $statut) {
        // Une seule offre RETENUE par demande : on prend une demande neuve pour celle-là.
        $cible = $statut === StatutOffre::Retenue ? idDemande() : $demande;
        $id = DB::table('offres')->insertGetId(ligneOffre($cible, ['statut' => $statut->value]), 'id_offre');

        expect(DB::table('offres')->where('id_offre', $id)->value('statut'))->toBe($statut->value);
    }
});

it('refuse deux offres du même intervenant sur la même demande', function () {
    $demande = idDemande();
    $intervenant = Utilisateur::factory()->create()->id_utilisateur;
    DB::table('offres')->insert(ligneOffre($demande, ['intervenant_id' => $intervenant]));

    expect(fn () => DB::table('offres')->insert(ligneOffre($demande, ['intervenant_id' => $intervenant])))
        ->toThrow(QueryException::class);
});

it('refuse une seconde offre retenue sur la même demande', function () {
    $demande = idDemande();
    DB::table('offres')->insert(ligneOffre($demande, ['statut' => 'RETENUE']));

    expect(fn () => DB::table('offres')->insert(ligneOffre($demande, ['statut' => 'RETENUE'])))
        ->toThrow(QueryException::class);
});

it('refuse une offre à montant nul', function () {
    $demande = idDemande();

    expect(fn () => DB::table('offres')->insert(ligneOffre($demande, ['montant' => 0])))
        ->toThrow(QueryException::class);
});

it('refuse une ligne de course à quantité nulle', function () {
    $demande = idDemande(['type' => 'COURSE', 'budget_max' => 10000]);

    expect(fn () => DB::table('lignes_course')->insert([
        'demande_id' => $demande,
        'libelle' => 'Riz 5 kg',
        'quantite' => 0,
    ]))->toThrow(QueryException::class);
});

it('accepte les nouvelles colonnes sur demandes', function () {
    $id = idDemande();

    DB::table('demandes')->where('id_demande', $id)->update([
        'date_modification' => now(),
        'date_cloture' => now(),
        'motif_annulation' => 'Motif test',
    ]);

    $demande = DB::table('demandes')->where('id_demande', $id)->first();

    expect($demande->date_modification)->not->toBeNull();
    expect($demande->date_cloture)->not->toBeNull();
    expect($demande->motif_annulation)->toBe('Motif test');
});

it('accepte les nouvelles colonnes sur offres', function () {
    $demande = idDemande();
    $id = DB::table('offres')->insertGetId(ligneOffre($demande), 'id_offre');

    DB::table('offres')->where('id_offre', $id)->update([
        'date_modification' => now(),
        'date_cloture' => now(),
        'motif_retrait' => 'Motif test',
    ]);

    $offre = DB::table('offres')->where('id_offre', $id)->first();

    expect($offre->date_modification)->not->toBeNull();
    expect($offre->date_cloture)->not->toBeNull();
    expect($offre->motif_retrait)->toBe('Motif test');
});

it('accepte une ligne de trace pour une demande', function () {
    $demande = idDemande();

    DB::table('transitions_demandes_offres')->insert([
        'demande_id' => $demande,
        'offre_id' => null,
        'ancien_statut' => 'PUBLIEE',
        'nouveau_statut' => 'ANNULEE',
        'acteur_id' => Utilisateur::factory()->create()->id_utilisateur,
        'acteur_type' => 'CLIENT',
        'motif_code' => 'ANNULATION_CLIENT',
        'date_creation' => now(),
    ]);

    $trace = DB::table('transitions_demandes_offres')->where('demande_id', $demande)->first();

    expect($trace)->not->toBeNull();
    expect($trace->nouveau_statut)->toBe('ANNULEE');
});

it('accepte une ligne de trace pour une offre', function () {
    $demande = idDemande();
    $offreId = DB::table('offres')->insertGetId(ligneOffre($demande), 'id_offre');

    DB::table('transitions_demandes_offres')->insert([
        'demande_id' => null,
        'offre_id' => $offreId,
        'ancien_statut' => 'EN_ATTENTE',
        'nouveau_statut' => 'RETIREE',
        'acteur_id' => Utilisateur::factory()->create()->id_utilisateur,
        'acteur_type' => 'INTERVENANT',
        'motif_code' => 'RETRAIT_INTERVENANT',
        'date_creation' => now(),
    ]);

    $trace = DB::table('transitions_demandes_offres')->where('offre_id', $offreId)->first();

    expect($trace)->not->toBeNull();
    expect($trace->nouveau_statut)->toBe('RETIREE');
});

it('refuse une trace avec les deux FK nulles', function () {
    expect(fn () => DB::table('transitions_demandes_offres')->insert([
        'demande_id' => null,
        'offre_id' => null,
        'ancien_statut' => 'PUBLIEE',
        'nouveau_statut' => 'ANNULEE',
        'acteur_id' => Utilisateur::factory()->create()->id_utilisateur,
        'acteur_type' => 'CLIENT',
        'motif_code' => 'ANNULATION_CLIENT',
        'date_creation' => now(),
    ]))->toThrow(QueryException::class);
});

it('refuse une trace avec les deux FK non nulles', function () {
    $demande = idDemande();
    $offreId = DB::table('offres')->insertGetId(ligneOffre($demande), 'id_offre');

    expect(fn () => DB::table('transitions_demandes_offres')->insert([
        'demande_id' => $demande,
        'offre_id' => $offreId,
        'ancien_statut' => 'PUBLIEE',
        'nouveau_statut' => 'ANNULEE',
        'acteur_id' => Utilisateur::factory()->create()->id_utilisateur,
        'acteur_type' => 'CLIENT',
        'motif_code' => 'ANNULATION_CLIENT',
        'date_creation' => now(),
    ]))->toThrow(QueryException::class);
});

it('refuse DELETE sur la table transitions', function () {
    $demande = idDemande();
    $traceId = DB::table('transitions_demandes_offres')->insertGetId([
        'demande_id' => $demande,
        'offre_id' => null,
        'ancien_statut' => 'PUBLIEE',
        'nouveau_statut' => 'ANNULEE',
        'acteur_id' => Utilisateur::factory()->create()->id_utilisateur,
        'acteur_type' => 'CLIENT',
        'motif_code' => 'ANNULATION_CLIENT',
        'date_creation' => now(),
    ], 'id_transition');

    expect(fn () => DB::table('transitions_demandes_offres')->where('id_transition', $traceId)->delete())
        ->toThrow(QueryException::class);
});
