<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Observability;

/**
 * Gives access to the correlation id that ties together a request, the logs
 * it writes, the jobs it dispatches and the events it publishes.
 */
interface CorrelationContext
{
    public const string HEADER = 'X-Correlation-Id';

    /**
     * Returns the current correlation id, creating one when none exists yet
     * (for example in a console command).
     */
    public function current(): string;

    /**
     * Replaces the current correlation id. Invalid values are ignored and a
     * fresh id is generated instead.
     */
    public function use(string $correlationId): string;
}
