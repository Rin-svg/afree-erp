<?php

declare(strict_types=1);

namespace Afree\Base\Events\Outbox;

use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Events\IntegrationEvent;
use Afree\Base\Contracts\Observability\CorrelationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class OutboxEventPublisher implements EventPublisher
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly OrganizationContext $organizations,
        private readonly CorrelationContext $correlation,
    ) {}

    public function publish(IntegrationEvent $event): string
    {
        $name = $event::eventName();
        $version = $event::eventVersion();

        if (preg_match(IntegrationEvent::NAME_PATTERN, $name) !== 1) {
            throw new InvalidArgumentException("Invalid integration event name [{$name}].");
        }

        if ($version < 1) {
            throw new InvalidArgumentException("Event [{$name}] must have a positive version.");
        }

        $id = (string) Str::uuid7();
        $now = Carbon::now();

        $this->database->table('base_outbox')->insert([
            'id' => $id,
            'event_name' => $name,
            'event_version' => $version,
            'organization_id' => $this->organizations->id(),
            'correlation_id' => $this->correlation->current(),
            'payload' => json_encode($event->payload(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'status' => OutboxStatus::Pending->value,
            'attempts' => 0,
            'occurred_at' => $now,
            'available_at' => $now,
        ]);

        return $id;
    }
}
