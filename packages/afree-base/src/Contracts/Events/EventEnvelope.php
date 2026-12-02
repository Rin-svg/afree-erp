<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Events;

use DateTimeImmutable;

/**
 * What a consumer receives: the event payload plus its delivery metadata.
 *
 * Listeners subscribe to the key "<name>.v<version>", for example
 * Event::listen('sales.order_confirmed.v1', ReserveStock::class), and
 * receive this envelope. Delivery is at least once, so consumers must be
 * idempotent (see Idempotency) using $messageId.
 */
final readonly class EventEnvelope
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $messageId,
        public string $name,
        public int $version,
        public ?string $organizationId,
        public ?string $correlationId,
        public DateTimeImmutable $occurredAt,
        public array $payload,
        public int $attempt,
    ) {}

    public static function listenerKey(string $name, int $version): string
    {
        return $name.'.v'.$version;
    }

    public function key(): string
    {
        return self::listenerKey($this->name, $this->version);
    }
}
