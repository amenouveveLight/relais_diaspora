<?php

namespace App\Console\Commands;

use App\Modules\Payment\Application\VerifierLitigesAutomatiques;
use Illuminate\Console\Command;

final class VerifierLitigesAutomatiquesCommand extends Command
{
    protected $signature = 'paiements:verifier-litiges';

    protected $description = 'Vérifie les paiements en attente de confirmation et ouvre automatiquement des litiges si le délai est dépassé';

    public function __construct(
        private readonly VerifierLitigesAutomatiques $verifierLitigesAutomatiques,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $compteur = $this->verifierLitigesAutomatiques->executer();

        $this->info("{$compteur} litige(s) ouvert(s) automatiquement.");

        return self::SUCCESS;
    }
}
