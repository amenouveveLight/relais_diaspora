<?php

require_once __DIR__.'/../vendor/autoload.php';

// Les tests tournent TOUJOURS sur la base relais_test. On écrase les trois sources que
// Laravel peut lire ($_SERVER, $_ENV, getenv) : le conteneur définit déjà DB_DATABASE
// dans son environnement, et phpunit.xml ne suffit pas à le remplacer.
foreach (['DB_CONNECTION' => 'pgsql', 'DB_DATABASE' => 'relais_test', 'DB_URL' => ''] as $cle => $valeur) {
    $_SERVER[$cle] = $_ENV[$cle] = $valeur;
    putenv("{$cle}={$valeur}");
}
