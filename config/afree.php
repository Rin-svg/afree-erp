<?php

declare(strict_types=1);

return [
    'version' => env('AFREE_ERP_VERSION', '0.1.0'),

    'audit' => [
        // Keys containing one of these fragments (case-insensitive) are
        // replaced by [REDACTED] in audit changes and metadata.
        'sensitive_keys' => [
            'password', 'secret', 'token', 'api_key', 'apikey', 'authorization',
            'cookie', 'card_number', 'cvv', 'iban',
        ],
    ],

    'outbox' => [
        // Messages delivered per relay run (the relay is scheduled every minute).
        'batch_size' => (int) env('AFREE_OUTBOX_BATCH_SIZE', 100),
        // After this many failed deliveries a message is dead-lettered.
        'max_attempts' => (int) env('AFREE_OUTBOX_MAX_ATTEMPTS', 10),
        // A claimed message is redelivered if its relay has not finished by then.
        'lease_seconds' => (int) env('AFREE_OUTBOX_LEASE_SECONDS', 300),
        // Retry delay: backoff_seconds * 2^(attempt - 1), capped.
        'backoff_seconds' => (int) env('AFREE_OUTBOX_BACKOFF_SECONDS', 30),
        'max_backoff_seconds' => (int) env('AFREE_OUTBOX_MAX_BACKOFF_SECONDS', 3600),
    ],

    'organizations' => [
        // MVP: one organization per installation. When exactly one
        // organization exists, requests without an authenticated user use it.
        'single_organization_fallback' => (bool) env('AFREE_SINGLE_ORGANIZATION_FALLBACK', true),
    ],

    'api_tokens' => [
        'default_expiration_days' => (int) env('AFREE_API_TOKEN_DEFAULT_EXPIRATION_DAYS', 90),
        'maximum_expiration_days' => (int) env('AFREE_API_TOKEN_MAXIMUM_EXPIRATION_DAYS', 365),
    ],

    'trusted_proxies' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_PROXIES', '')),
    ))),
];
