<?php

namespace App\Console\Commands;

use App\Modules\Messaging\Infrastructure\Models\Message;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

final class PurgeMessages extends Command
{
    protected $signature = 'purge:messages';

    protected $description = 'Purge les messages de chat de plus de 2 ans';

    public function handle(): int
    {
        $seuil = now()->subYears(2);

        try {
            $count = Message::where('date_creation', '<', $seuil)->delete();

            Log::info('Purge messages anciens', [
                'command' => 'purge:messages',
                'count' => $count,
                'seuil' => $seuil->toIso8601String(),
            ]);

            $this->info("{$count} messages purgés.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('Erreur purge messages', [
                'command' => 'purge:messages',
                'error' => $e->getMessage(),
            ]);

            $this->error('Erreur lors de la purge : '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
