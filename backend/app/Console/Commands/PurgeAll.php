<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

final class PurgeAll extends Command
{
    protected $signature = 'purge:all';

    protected $description = 'Exécute toutes les commandes de purge';

    public function handle(): int
    {
        $this->info('Exécution de toutes les purges...');

        $commands = [
            'purge:otp-expire',
            'purge:messages',
            'purge:fichiers',
            'purge:detections',
            'purge:jobs',
        ];

        foreach ($commands as $command) {
            $this->info("Exécution : {$command}");
            $this->call($command);
        }

        Log::info('Purge complète exécutée', [
            'command' => 'purge:all',
            'commands' => $commands,
        ]);

        $this->info('Toutes les purges terminées.');

        return self::SUCCESS;
    }
}
