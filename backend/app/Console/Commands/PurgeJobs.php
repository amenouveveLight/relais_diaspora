<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class PurgeJobs extends Command
{
    protected $signature = 'purge:jobs';

    protected $description = 'Purge les jobs exécutés depuis plus de 30 jours';

    public function handle(): int
    {
        $seuil = now()->subDays(30);

        try {
            $count = DB::table('jobs')
                ->where('reserved_at', '<', $seuil)
                ->delete();

            // Purge also completed jobs from job_batches if exists
            if (DB::getSchemaBuilder()->hasTable('job_batches')) {
                DB::table('job_batches')
                    ->where('finished_at', '<', $seuil)
                    ->delete();
            }

            Log::info('Purge jobs anciens', [
                'command' => 'purge:jobs',
                'count' => $count,
                'seuil' => $seuil->toIso8601String(),
            ]);

            $this->info("{$count} jobs purgés.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('Erreur purge jobs', [
                'command' => 'purge:jobs',
                'error' => $e->getMessage(),
            ]);

            $this->error('Erreur lors de la purge : '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
