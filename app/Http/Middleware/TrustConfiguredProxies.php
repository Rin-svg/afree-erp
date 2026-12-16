<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;

final class TrustConfiguredProxies extends TrustProxies
{
    public function __construct()
    {
        $proxies = (array) config('afree.trusted_proxies', []);
        $this->proxies = $proxies === [] ? null : $proxies;
    }
}
