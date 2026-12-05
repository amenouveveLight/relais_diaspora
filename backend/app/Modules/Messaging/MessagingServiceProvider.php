<?php

namespace App\Modules\Messaging;

use App\Modules\Shared\ModuleServiceProvider;

final class MessagingServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }
}
