<?php

namespace App\Modules\Payment;

use App\Modules\Shared\ModuleServiceProvider;

final class PaymentServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }
}
