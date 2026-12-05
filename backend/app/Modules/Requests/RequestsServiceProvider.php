<?php

namespace App\Modules\Requests;

use App\Modules\Shared\ModuleServiceProvider;

final class RequestsServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }
}
