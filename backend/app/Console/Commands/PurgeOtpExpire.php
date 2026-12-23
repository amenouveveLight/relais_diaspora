<?php

namespace App\Console\Commands;

use App\Modules\Identity\Infrastructure\Models\CodeOtp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

final class PurgeOtpExpire extends Command
{
    protected $signature = 'purge:otp-expire';

    protected $description = 'Purge les codes OTP expirés depuis plus de 7 jours';

    public function handle(): int
    {
        $seuil = now()->subDays(7);

        try {
            $count = CodeOtp::where(function ($query) use ($seuil) {
                $query->where('expire_le', '<', $seuil)
                    ->orWhere(function ($q) use ($seuil) {
                        $q->where('utilise_le', '<', $seuil)
                            ->whereNotNull('utilise_le');
                    });
            })->delete();

            Log::info('Purge OTP expirés', [
                'command' => 'purge:otp-expire',
                'count' => $count,
                'seuil' => $seuil->toIso8601String(),
            ]);

            $this->info("{$count} codes OTP purgés.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('Erreur purge OTP', [
                'command' => 'purge:otp-expire',
                'error' => $e->getMessage(),
            ]);

            $this->error('Erreur lors de la purge : '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
