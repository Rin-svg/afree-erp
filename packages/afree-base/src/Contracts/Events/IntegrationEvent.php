<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Events;

/**
 * A business fact published by a module for other modules, such as
 * "sales.order_confirmed" version 1.
 *
 * Events are immutable and versioned: a breaking change to the payload
 * requires a new version, and consumers subscribe to an exact version.
 * The payload only contains JSON scalars, arrays and UUID references; never
 * Eloquent models or objects from the emitting module.
 */
interface IntegrationEvent
{
    /** Pattern of event names: "<module>.<snake_case_fact>". */
    public const string NAME_PATTERN = '/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/';

    public static function eventName(): string;

    public static function eventVersion(): int;

    /**
     * @return array<string, mixed>
     */
    public function payload(): array;
}
