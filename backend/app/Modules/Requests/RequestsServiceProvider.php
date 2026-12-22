<?php

namespace App\Modules\Requests;

use App\Modules\Payment\Domain\FondsSequestres;
use App\Modules\Payment\Domain\PaiementCloture;
use App\Modules\Payment\Domain\PaiementRembourse;
use App\Modules\Requests\Application\AnnulerMissionApresRemboursement;
use App\Modules\Requests\Application\ConfirmerMissionApresPaiement;
use App\Modules\Requests\Application\DemarrerMissionApresSequestre;
use App\Modules\Requests\Domain\LecteurMission;
use App\Modules\Requests\Domain\VerificateurParticipantConversation;
use App\Modules\Requests\Infrastructure\Services\LecteurMissionEloquent;
use App\Modules\Requests\Infrastructure\Services\VerificateurParticipantConversationEloquent;
use App\Modules\Shared\ModuleServiceProvider;

final class RequestsServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    public function register(): void
    {
        parent::register();

        $this->app->bind(LecteurMission::class, LecteurMissionEloquent::class);
        $this->app->bind(VerificateurParticipantConversation::class, VerificateurParticipantConversationEloquent::class);
        $this->app['events']->listen(FondsSequestres::class, DemarrerMissionApresSequestre::class);
        $this->app['events']->listen(PaiementCloture::class, ConfirmerMissionApresPaiement::class);
        $this->app['events']->listen(PaiementRembourse::class, AnnulerMissionApresRemboursement::class);
    }
}
