<?php

<?php

<?php

namespace App\Modules\Payment;

use App\Modules\Payment\Application\Ports\PspClient;
use App\Modules\Payment\Infrastructure\Services\PspClientFake;
use App\Modules\Payment\Infrastructure\Services\PspSignatureService;
use App\Modules\Shared\ModuleServiceProvider;

final class PaymentServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    public function register(): void
    {
        $this->app->bind(PspClient::class, PspClientFake::class);

        $this->app->bind(PspSignatureService::class, function () {
            return new PspSignatureService(
                config('parametres.psp_webhook_secret')
            );
        });
    }
}
