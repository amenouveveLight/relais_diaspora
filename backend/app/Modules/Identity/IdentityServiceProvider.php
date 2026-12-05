<?php

namespace App\Modules\Identity;

use App\Modules\Shared\ModuleServiceProvider;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }
}
