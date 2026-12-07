<?php

require_once __DIR__.'/../vendor/autoload.php';

// Les tests tournent TOUJOURS sur relais_test et avec des pilotes en mémoire. Le conteneur
// définit déjà ces variables et phpunit.xml ne suffit pas à les remplacer : on écrase les
// trois sources que Laravel peut lire ($_SERVER, $_ENV, getenv).
$forcees = [
    'DB_CONNECTION' => 'pgsql',
    'DB_DATABASE' => 'relais_test',
    'DB_URL' => '',
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'BROADCAST_CONNECTION' => 'null',
    'MAIL_MAILER' => 'array',
    'BCRYPT_ROUNDS' => '4',
];

foreach ($forcees as $cle => $valeur) {
    $_SERVER[$cle] = $_ENV[$cle] = $valeur;
    putenv("{$cle}={$valeur}");
}
