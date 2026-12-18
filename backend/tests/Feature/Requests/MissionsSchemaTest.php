<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Requests\Domain\StatutMission;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function missionsSchemaFixture(): array
{
    $client = Utilisateur::factory()->role(Role::Client)->create();
    $intervenant = Utilisateur::factory()->role(Role::Intervenant)->create();
    $demandeId = DB::table('demandes')->insertGetId([
        'demandeur_id' => $client->id_utilisateur,
        'type' => 'SERVICE',
        'titre' => 'Mission schema',
        'description' => 'Description',
        'lieu' => 'Lomé',
    ], 'id_demande');
    $offreId = DB::table('offres')->insertGetId([
        'demande_id' => $demandeId,
        'intervenant_id' => $intervenant->id_utilisateur,
        'proposition' => 'Proposition',
        'montant' => 1000,
        'delai_jours' => 1,
        'statut' => 'RETENUE',
    ], 'id_offre');

    return [
        'client_id' => $client->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'demande_id' => $demandeId,
        'offre_id' => $offreId,
    ];
}

function insererMissionSchema(array $fixture, string $statut): int
{
    return DB::table('missions')->insertGetId([
        ...$fixture,
        'statut' => $statut,
    ], 'id_mission');
}

it('accepte en base chaque valeur de StatutMission', function () {
    foreach (StatutMission::cases() as $statut) {
        $fixture = missionsSchemaFixture();
        $missionId = insererMissionSchema($fixture, $statut->value);

        expect(DB::table('missions')->where('id_mission', $missionId)->value('statut'))
            ->toBe($statut->value);
    }
});

it('refuse un statut de mission inconnu', function () {
    $fixture = missionsSchemaFixture();

    expect(fn () => insererMissionSchema($fixture, 'INCONNU'))
        ->toThrow(QueryException::class);
});

it('accepte en base chaque valeur de StatutMission comme étape', function () {
    foreach (StatutMission::cases() as $statut) {
        $fixture = missionsSchemaFixture();
        $missionId = insererMissionSchema($fixture, StatutMission::Attribuee->value);
        $etapeId = DB::table('etapes_mission')->insertGetId([
            'mission_id' => $missionId,
            'acteur_id' => $fixture['client_id'],
            'statut' => $statut->value,
        ], 'id_etape');

        expect(DB::table('etapes_mission')->where('id_etape', $etapeId)->value('statut'))
            ->toBe($statut->value);
    }
});

it('refuse un statut inconnu pour une étape de mission', function () {
    $fixture = missionsSchemaFixture();
    $missionId = insererMissionSchema($fixture, StatutMission::Attribuee->value);

    expect(fn () => DB::table('etapes_mission')->insert([
        'mission_id' => $missionId,
        'acteur_id' => $fixture['client_id'],
        'statut' => 'INCONNU',
    ]))->toThrow(QueryException::class);
});

it('interdit plusieurs missions pour une même demande ou une même offre', function () {
    $fixture = missionsSchemaFixture();
    insererMissionSchema($fixture, StatutMission::Attribuee->value);

    expect(fn () => insererMissionSchema($fixture, StatutMission::Attribuee->value))
        ->toThrow(QueryException::class);
});
