<?php

namespace App\Modules\Identity;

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

    public function boot(): void
    {
        parent::boot();

        RateLimiter::for('otp', fn (Request $request) => [
            Limit::perMinute(5)->by('otp:'.Str::lower((string) $request->input('email'))),
            Limit::perMinute(20)->by('otp-ip:'.$request->ip()),
        ]);
    }
}
