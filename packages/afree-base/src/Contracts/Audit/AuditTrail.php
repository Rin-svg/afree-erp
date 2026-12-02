<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Audit;

/**
 * Records who did what, on which record, for which organization.
 *
 * Entries are written in the caller's transaction: an operation that rolls
 * back leaves no audit entry, and a committed operation always has one.
 * Sensitive keys (passwords, tokens, secrets...) are redacted before storage.
 */
interface AuditTrail
{
    /** Dotted, lower-case action name such as "sales.order.confirmed". */
    public const string ACTION_PATTERN = '/^[a-z][a-z0-9_]*(?:\.[a-z][a-z0-9_]*){1,4}$/';

    /**
     * @param  array<string, mixed>  $changes  usually ['before' => [...], 'after' => [...]]
     * @param  array<string, mixed>  $metadata  free-form context
     */
    public function record(
        string $action,
        ?string $subjectType = null,
        ?string $subjectId = null,
        array $changes = [],
        array $metadata = [],
    ): void;
}
