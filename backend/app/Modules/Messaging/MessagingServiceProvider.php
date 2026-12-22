<?php

namespace App\Modules\Messaging;

use App\Modules\Messaging\Domain\AnonymiseurMessagesAuteur;
use App\Modules\Messaging\Infrastructure\Services\AnonymiseurMessagesAuteurEloquent;
use App\Modules\Shared\ModuleServiceProvider;

final class MessagingServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    public function register(): void
    {
        parent::register();

        $this->app->bind(AnonymiseurMessagesAuteur::class, AnonymiseurMessagesAuteurEloquent::class);
    }
}
