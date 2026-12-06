<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Garde-fou : RefreshDatabase vide la base. On vérifie la base RÉELLEMENT utilisée
     * par Laravel, avant que le moindre trait de test ne s'exécute.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connexion = $app['config']->get('database.default');
        $base = (string) $app['config']->get("database.connections.{$connexion}.database");

        if (! str_ends_with($base, '_test')) {
            throw new RuntimeException("Tests interrompus : la base utilisée est « {$base} » (attendu : *_test).");
        }

        return $app;
    }
}
