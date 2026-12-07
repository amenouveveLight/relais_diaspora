<?php

namespace App\Modules\Identity;

use App\Modules\Identity\Application\Ports\EnvoyeurCodeOtp;
use App\Modules\Identity\Infrastructure\Notifications\EnvoyeurOtpLog;
use App\Modules\Shared\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    public function register(): void
    {
        parent::register();

        $this->app->bind(EnvoyeurCodeOtp::class, EnvoyeurOtpLog::class);
    }

    public function boot(): void
    {
        parent::boot();

        RateLimiter::for('otp', fn (Request $request) => [
            Limit::perMinute(5)->by('otp:'.Str::lower((string) $request->input('email'))),
            Limit::perMinute(20)->by('otp-ip:'.$request->ip()),
        ]);

        RateLimiter::for('otp-demande', fn (Request $request) => [
            Limit::perHour(3)->by('otp-demande:'.Str::lower((string) $request->input('email'))),
            Limit::perHour(10)->by('otp-demande-ip:'.$request->ip()),
        ]);

        RateLimiter::for('connexion', fn (Request $request) => [
            Limit::perMinute(5)->by('connexion:'.Str::lower((string) $request->input('email'))),
            Limit::perMinute(20)->by('connexion-ip:'.$request->ip()),
        ]);

        RateLimiter::for('inscription', fn (Request $request) => [
            Limit::perHour(10)->by('inscription-ip:'.$request->ip()),
        ]);
    }
}
