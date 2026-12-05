<?php

namespace App\Modules\Moderation;

use App\Modules\Shared\ModuleServiceProvider;

final class ModerationServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }
}
