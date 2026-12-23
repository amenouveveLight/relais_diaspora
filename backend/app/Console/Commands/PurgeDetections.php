<?php

namespace App\Console\Commands;

use App\Modules\Moderation\Infrastructure\Models\Detection;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

final class PurgeDetections extends Command
{
    protected $signature = 'purge:detections';

    protected $description = 'Purge les détections de modération de plus de 6 mois';

    public function handle(): int
    {
        $seuil = now()->subMonths(6);

        try {
            $count = Detection::where('date_creation', '<', $seuil)->delete();

            Log::info('Purge détections anciennes', [
                'command' => 'purge:detections',
                'count' => $count,
                'seuil' => $seuil->toIso8601String(),
            ]);

            $this->info("{$count} détections purgées.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('Erreur purge détections', [
                'command' => 'purge:detections',
                'error' => $e->getMessage(),
            ]);

            $this->error('Erreur lors de la purge : '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
