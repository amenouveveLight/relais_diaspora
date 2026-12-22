<?php

namespace App\Modules\Identity;

use App\Modules\Identity\Application\EmettreOtp;
use App\Modules\Identity\Application\Ports\EnvoyeurCodeOtp;
use App\Modules\Identity\Application\VerifierOtp;
use App\Modules\Identity\Domain\EmetteurOtp as EmetteurOtpContrat;
use App\Modules\Identity\Domain\GestionUtilisateurModeration;
use App\Modules\Identity\Domain\LecteurRoleUtilisateur;
use App\Modules\Identity\Domain\LecteurUtilisateur;
use App\Modules\Identity\Domain\VerificateurOtp as VerificateurOtpContrat;
use App\Modules\Identity\Infrastructure\Annuaire\AnnuaireIntervenantsEloquent;
use App\Modules\Identity\Infrastructure\Notifications\EnvoyeurOtpLog;
use App\Modules\Identity\Infrastructure\Services\GestionUtilisateurModerationEloquent;
use App\Modules\Identity\Infrastructure\Services\LecteurRoleUtilisateurEloquent;
use App\Modules\Identity\Infrastructure\Services\LecteurUtilisateurEloquent;
use App\Modules\Requests\Domain\AnnuaireIntervenants;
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
        $this->app->bind(EmetteurOtpContrat::class, EmettreOtp::class);
        $this->app->bind(VerificateurOtpContrat::class, VerifierOtp::class);
        $this->app->bind(AnnuaireIntervenants::class, AnnuaireIntervenantsEloquent::class);   // ← la nouvelle ligne
        $this->app->bind(GestionUtilisateurModeration::class, GestionUtilisateurModerationEloquent::class);
        $this->app->bind(LecteurRoleUtilisateur::class, LecteurRoleUtilisateurEloquent::class);
        $this->app->bind(LecteurUtilisateur::class, LecteurUtilisateurEloquent::class);
    }

    public function boot(): void
    {
        parent::boot();

        RateLimiter::for('otp', fn (Request $request) => [
            Limit::perMinute(5)->by('otp:'.Str::lower((string) $request->input('email'))),
            Limit::perMinute(20)->by('otp-ip:'.$request->ip()),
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
