<?php

use Afree\Base\AfreeBaseServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AfreeBaseServiceProvider::class,
    Afree\Purchase\PurchaseServiceProvider::class,
];
