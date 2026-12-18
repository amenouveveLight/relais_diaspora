<?php

namespace App\Modules\Requests;

use App\Modules\Requests\Domain\VerificateurParticipantConversation;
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

        $this->app->bind(VerificateurParticipantConversation::class, VerificateurParticipantConversationEloquent::class);
    }
}
