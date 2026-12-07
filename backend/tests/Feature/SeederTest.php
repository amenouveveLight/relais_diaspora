<?php

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

it('crée les comptes de démonstration', function () {
    $this->seed(DatabaseSeeder::class);

    $parRole = Utilisateur::query()->get()->groupBy(fn ($u) => $u->role->value)->map->count();

    expect($parRole['CLIENT'])->toBe(1)
        ->and($parRole['INTERVENANT'])->toBe(2)
        ->and($parRole['RESPONSABLE'])->toBe(1)
        ->and($parRole['ADMINISTRATEUR'])->toBe(1);
});

it('crée un intervenant validé et un intervenant en attente', function () {
    $this->seed(DatabaseSeeder::class);

    expect(DB::table('profils_intervenant')->where('statut_validation', 'VALIDE')->count())->toBe(1)
        ->and(DB::table('profils_intervenant')->where('statut_validation', 'EN_ATTENTE')->count())->toBe(1);
});

it('refuse de tourner en production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => (new DatabaseSeeder)->run())->toThrow(RuntimeException::class);

    expect(Utilisateur::count())->toBe(0);
});
