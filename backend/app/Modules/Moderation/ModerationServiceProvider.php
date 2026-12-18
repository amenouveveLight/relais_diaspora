<?php

namespace App\Modules\Moderation;

use App\Modules\Moderation\Application\AnalyserTexte;
use App\Modules\Moderation\Application\DetecterNumeroEclate;
use App\Modules\Moderation\Domain\AnalyseurTexteModeration;
use App\Modules\Shared\ModuleServiceProvider;

final class ModerationServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    public function register(): void
    {
        parent::register();

        $this->app->singleton(DetecterNumeroEclate::class);
        $this->app->bind(AnalyseurTexteModeration::class, AnalyserTexte::class);
    }
}
