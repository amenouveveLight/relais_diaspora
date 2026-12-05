<?php

use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\Messaging\MessagingServiceProvider;
use App\Modules\Moderation\ModerationServiceProvider;
use App\Modules\Payment\PaymentServiceProvider;
use App\Modules\Requests\RequestsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    RequestsServiceProvider::class,
    MessagingServiceProvider::class,
    ModerationServiceProvider::class,
    PaymentServiceProvider::class,
];
