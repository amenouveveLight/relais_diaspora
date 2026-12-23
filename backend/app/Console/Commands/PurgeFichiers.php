<?php

namespace App\Console\Commands;

use App\Modules\Requests\Infrastructure\Models\Fichier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class PurgeFichiers extends Command
{
    protected $signature = 'purge:fichiers';

    protected $description = 'Purge les fichiers de plus de 3 ans';

    public function handle(): int
    {
        $seuil = now()->subYears(3);

        try {
            $fichiers = Fichier::where('date_depot', '<', $seuil)->get();

            $count = 0;
            foreach ($fichiers as $fichier) {
                // Supprimer le fichier physique du stockage
                if (Storage::disk('private')->exists($fichier->nom_stockage)) {
                    Storage::disk('private')->delete($fichier->nom_stockage);
                }

                $fichier->delete();
                $count++;
            }

            Log::info('Purge fichiers anciens', [
                'command' => 'purge:fichiers',
                'count' => $count,
                'seuil' => $seuil->toIso8601String(),
            ]);

            $this->info("{$count} fichiers purgés.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('Erreur purge fichiers', [
                'command' => 'purge:fichiers',
                'error' => $e->getMessage(),
            ]);

            $this->error('Erreur lors de la purge : '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
