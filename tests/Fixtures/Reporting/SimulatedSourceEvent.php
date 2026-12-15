<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reporting;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * DONNÉES FICTIVES : événement simulé d'un module source (ventes, facturation,
 * stocks, RH) qui n'existe pas encore. Le format suit le contrat attendu,
 * décrit dans modules/afree_reporting/docs/events.md.
 */
abstract class SimulatedSourceEvent implements IntegrationEvent
{
    /** @param array<string, mixed> $payload */
    final public function __construct(private readonly array $payload) {}

    public static function eventVersion(): int
    {
        return 1;
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return $this->payload;
    }
}
