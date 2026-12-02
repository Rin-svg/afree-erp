<?php

declare(strict_types=1);

return [
    'version' => env('AFREE_ERP_VERSION', '0.1.0'),

    'organizations' => [
        // MVP: one organization per installation. When exactly one
        // organization exists, requests without an authenticated user use it.
        'single_organization_fallback' => (bool) env('AFREE_SINGLE_ORGANIZATION_FALLBACK', true),
    ],
];
